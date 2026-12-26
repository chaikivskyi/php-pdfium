(function () {
    if (!window.SphinxRtdTheme || !window.SphinxRtdTheme.Navigation || !window.jQuery) {
        return;
    }

    var $ = window.jQuery;

    function decodeHash(raw) {
        if (!raw) {
            return "#";
        }
        try {
            return decodeURIComponent(raw);
        } catch (err) {
            return raw;
        }
    }

    function findNavLink($menu, href) {
        return $menu.find("a").filter(function () {
            return this.getAttribute("href") === href;
        }).first();
    }

    window.SphinxRtdTheme.Navigation.reset = function () {
        var raw = window.location.hash || "#";
        var decoded = decodeHash(raw);
        try {
            var $menu = $(".wy-menu-vertical");
            var $link = findNavLink($menu, decoded);
            if ($link.length === 0 && raw !== decoded) {
                $link = findNavLink($menu, raw);
            }
            if ($link.length === 0 && decoded.length > 1) {
                var target = document.getElementById(decoded.slice(1));
                if (target) {
                    var section = target.closest("section, div.section");
                    if (section && section.id) {
                        $link = findNavLink($menu, "#" + section.id);
                    }
                }
            }
            if ($link.length === 0) {
                $link = findNavLink($menu, "#");
            }
            if ($link.length > 0) {
                $(".wy-menu-vertical .current")
                    .removeClass("current")
                    .attr("aria-expanded", "false");
                $link.addClass("current").attr("aria-expanded", "true");
                $link.closest("li.toctree-l1").parent()
                    .addClass("current")
                    .attr("aria-expanded", "true");
                for (var level = 1; level <= 10; level++) {
                    $link.closest("li.toctree-l" + level)
                        .addClass("current")
                        .attr("aria-expanded", "true");
                }
                $link[0].scrollIntoView({ block: "nearest" });
            }
        } catch (err) {
            console.log("Error expanding nav for anchor", err);
        }
    };

    function matchesTokens(text, tokens) {
        for (var i = 0; i < tokens.length; i++) {
            if (text.indexOf(tokens[i]) === -1) {
                return false;
            }
        }
        return true;
    }

    function initApiFilter() {
        var $apiItem = $(".wy-menu-vertical > ul > li.toctree-l1.current").filter(function () {
            return $(this).find("a").filter(function () {
                var href = this.getAttribute("href") || "";
                return href.indexOf("#Pdfium\\") === 0;
            }).length > 0;
        }).first();

        if ($apiItem.length === 0) {
            return;
        }

        var $topList = $apiItem.children("ul").first();
        if ($topList.length === 0) {
            return;
        }

        var $box = $('<div class="api-filter"></div>');
        var $input = $('<input type="search" placeholder="Filter API\u2026" aria-label="Filter PHP API" autocomplete="off" spellcheck="false">');
        var $empty = $('<div class="api-filter-empty" role="status">No matching API entries.</div>');
        $box.append($input);
        $topList.before($box);
        $topList.after($empty);

        var $allItems = $topList.find("li");

        function filterNode($li, tokens) {
            var label = $li.children("a").first().text().trim().toLowerCase();
            var selfMatch = matchesTokens(label, tokens);
            var $children = $li.children("ul").children("li");
            var anyChildMatch = false;

            $children.each(function () {
                if (filterNode($(this), tokens)) {
                    anyChildMatch = true;
                }
            });

            if (selfMatch || anyChildMatch) {
                $li.removeClass("api-filter-hidden");
                if (anyChildMatch) {
                    $li.addClass("api-filter-open");
                } else if (selfMatch && $li.hasClass("toctree-l2") && $children.length > 0) {
                    $li.addClass("api-filter-open");
                    $children.removeClass("api-filter-hidden");
                } else {
                    $li.removeClass("api-filter-open");
                }
                return true;
            }

            $li.addClass("api-filter-hidden").removeClass("api-filter-open");
            return false;
        }

        function applyFilter() {
            var raw = $input.val().trim().toLowerCase();
            if (!raw) {
                $apiItem.removeClass("api-filtering");
                $allItems.removeClass("api-filter-hidden api-filter-open");
                $empty.removeClass("is-visible");
                window.SphinxRtdTheme.Navigation.reset();
                return;
            }

            var tokens = raw.split(/\s+/);
            $apiItem.addClass("api-filtering");
            var anyMatch = false;
            $topList.children("li").each(function () {
                if (filterNode($(this), tokens)) {
                    anyMatch = true;
                }
            });
            $empty.toggleClass("is-visible", !anyMatch);
        }

        $input.on("input search", applyFilter);
        $input.on("keydown", function (event) {
            if (event.key === "Escape") {
                $input.val("");
                applyFilter();
                $input.blur();
            }
        });
    }

    $(initApiFilter);
})();
