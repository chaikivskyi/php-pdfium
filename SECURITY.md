# Security policy

## Supported versions

Security fixes go into a new release. Only the latest release is supported, so please upgrade to it
before reporting a problem.

## Reporting a vulnerability

Please do not report vulnerabilities in public issues or pull requests.

Report them privately on GitHub: open the repository's **Security** tab and choose
[**Report a vulnerability**](https://github.com/chaikivskyi/php-pdfium/security/advisories/new).
If that is not available to you, open an issue that only asks for a private contact, without any
details of the problem.

Please include:

- the versions of php-pdfium (`Pdfium\VERSION`), PDFium (`Pdfium\PDFIUM_BUILD`) and PHP, whether PHP
  is NTS or ZTS, and your platform;
- what an attacker can do, and what they need to control, such as the contents of a PDF or image;
- a short PHP script and the file that reproduce the problem.

Once a fix is released, the vulnerability is published as a GitHub security advisory. Tell us if you
want to be credited.

## Scope

Crashes, memory errors and excessive CPU or memory use caused by an untrusted PDF, image or font are
in scope.

Report vulnerabilities in PDFium itself to the
[Chromium project](https://www.chromium.org/Home/chromium-security/reporting-security-bugs/). If a
released PDFium fix is missing from the version php-pdfium downloads, report that here.
