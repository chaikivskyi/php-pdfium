#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"

#ifdef ZTS
#include <pthread.h>
#include <time.h>
#include "zend_exceptions.h"
#include "zend_observer.h"

#define LOCK_TIMEOUT_MAX 1e9

static pthread_mutex_t mutex = PTHREAD_MUTEX_INITIALIZER;
static pthread_condattr_t cond_attr;
static bool busy;
ZEND_TLS bool held;

/* A thread in the queue for PDFium; lives on that thread's stack. */
typedef struct _waiter {
	pthread_cond_t wake;
	bool granted;
	struct _waiter *next;
} waiter;

static waiter *queue;

static struct timespec deadline_after(double seconds)
{
	struct timespec t;

	seconds = MIN(seconds, LOCK_TIMEOUT_MAX);
	clock_gettime(CLOCK_MONOTONIC, &t);
	t.tv_sec += (time_t) seconds;
	t.tv_nsec += (long) ((seconds - (double) (time_t) seconds) * 1e9);
	if (t.tv_nsec >= 1000000000L) {
		t.tv_sec++;
		t.tv_nsec -= 1000000000L;
	}
	return t;
}

static bool wait_until(pthread_cond_t *wake, const struct timespec *deadline)
{
#ifdef __APPLE__
	/* macOS cannot wait on the monotonic clock, only for a length of time. */
	struct timespec now, left;

	clock_gettime(CLOCK_MONOTONIC, &now);
	left.tv_sec = deadline->tv_sec - now.tv_sec;
	left.tv_nsec = deadline->tv_nsec - now.tv_nsec;
	if (left.tv_nsec < 0) {
		left.tv_sec--;
		left.tv_nsec += 1000000000L;
	}
	return left.tv_sec >= 0 && pthread_cond_timedwait_relative_np(wake, &mutex, &left) == 0;
#else
	return pthread_cond_timedwait(wake, &mutex, deadline) == 0;
#endif
}

/* Waits in the queue until pdfium_leave() hands PDFium over. A negative timeout waits without a limit. */
static bool wait_in_queue(double timeout)
{
	waiter self = {0}, **link = &queue;
	struct timespec deadline = {0};
	bool in_time = true;

	if (timeout > 0) {
		deadline = deadline_after(timeout);
	}
	pthread_cond_init(&self.wake, &cond_attr);
	while (*link) {
		link = &(*link)->next;
	}
	*link = &self;
	while (!self.granted && in_time) {
		if (timeout > 0) {
			in_time = wait_until(&self.wake, &deadline);
		} else {
			pthread_cond_wait(&self.wake, &mutex);
		}
	}
	if (!self.granted) {
		for (link = &queue; *link != &self; link = &(*link)->next) {
		}
		*link = self.next;
	}
	pthread_cond_destroy(&self.wake);
	return self.granted;
}

static bool acquire(double timeout)
{
	bool got = true;

	pthread_mutex_lock(&mutex);
	if (!busy) {
		busy = true;
	} else {
		got = timeout != 0 && wait_in_queue(timeout);
	}
	pthread_mutex_unlock(&mutex);
	return got;
}

bool pdfium_enter(void)
{
	ZEND_ASSERT(!held);
	held = acquire(zend_ini_double("pdfium.lock_timeout", strlen("pdfium.lock_timeout"), false));
	if (!held) {
		zend_throw_exception(pdfium_ce_busy_exception, "PDFium is in use by another thread", 0);
	}
	return held;
}

void pdfium_enter_wait(void)
{
	ZEND_ASSERT(!held);
	held = acquire(-1);
}

/* Hands PDFium to the thread that has waited longest, if any, and leaves it busy: a thread that calls PDFium in a
 * loop would otherwise take it back before the others wake up, and they would time out. */
void pdfium_leave(void)
{
	ZEND_ASSERT(held);
	held = false;
	pthread_mutex_lock(&mutex);
	if (queue) {
		waiter *first = queue;

		queue = first->next;
		first->granted = true;
		pthread_cond_signal(&first->wake);
	} else {
		busy = false;
	}
	pthread_mutex_unlock(&mutex);
}

static void on_error(int type, zend_string *file, uint32_t line, zend_string *message)
{
	if ((type & E_FATAL_ERRORS) && held) {
		pdfium_leave();
	}
}

void pdfium_guard_startup(void)
{
	pthread_condattr_init(&cond_attr);
#ifndef __APPLE__
	pthread_condattr_setclock(&cond_attr, CLOCK_MONOTONIC);
#endif
	zend_observer_error_register(on_error);
}

void pdfium_guard_shutdown(void)
{
	pthread_condattr_destroy(&cond_attr);
}
#endif
