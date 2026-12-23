(function () {
  "use strict";
  var S = window.CSE, A = S.data, el = S.el;

  S.views.docs = function (root) {
    root.appendChild(el("h1", null, ["Traceability by application area"]));
    root.appendChild(el("p", { class: "lead" }, [
      "Classes are grouped by their location in Hijauku so findings can be reviewed by panel or shared application code."
    ]));

    [
      ["MANAGER", "Manager panel"],
      ["FIELD_STAFF", "Field staff panel"],
      ["CITIZEN", "Citizen panel"],
      ["SHARED", "Shared Filament components"],
      ["APP_CORE", "Application actions, models, and policies"],
      ["PROJECT", "Other PHP project files"]
    ].forEach(function (area) {
      var list = A.classes.filter(function (c) { return c.docs.indexOf(area[0]) >= 0; });
      var cols = [
        { key: "name", label: "Class", render: function (c) { return S.classLink(c.fqcn); }, text: function (c) { return c.fqcn; } },
        { key: "note", label: "Application area", sortable: false, text: function (c) { return c.doc_notes[area[0]]; }, render: function (c) { return c.doc_notes[area[0]] || ""; } },
        { key: "worst", label: "Worst", num: true, sortVal: function (c) { return -c.worst; }, render: function (c) { return S.badge(c.worst); } },
        { key: "risk", label: "Risk", num: true },
        { key: "sloc", label: "SLOC", num: true }
      ];
      root.appendChild(S.card(area[1] + " (" + list.length + " classes)", [S.table(cols, list, { sortKey: "risk", placeholder: "", csv: area[0].toLowerCase() + "-classes.csv", limit: 100 })]));
    });
  };

  S.views.about = function (root) {
    var M = A.meta;
    root.appendChild(el("h1", null, ["About this analysis"]));
    root.appendChild(S.card("Scope", [el("ul", null, [
      el("li", null, ["Source: ", el("code", null, [M.repo]), ", branch ", el("code", null, [M.branch]), ", revision ", el("code", null, [M.commit.slice(0, 7)]), ", generated " + M.generated + "."]),
      el("li", null, [M.totals.classes + " classes in " + M.totals.files + " PHP files, " + M.totals.sloc.toLocaleString() + " SLOC, and " + M.totals.methods + " methods. The analyzer scans app/, routes/, and database/."]),
      el("li", null, ["Method: a purpose-built PHP lexer and structure parser computes metrics; smell detectors follow Fowler & Beck, ", el("i", null, ["Refactoring"]), ". Source and scripts are in the ", el("code", null, ["analyzer/"]), " folder."])
    ])]));
    var rub = el("table", { class: "grid" }, [el("tr", null, [el("th", null, ["Priority"]), el("th", null, ["Meaning"]), el("th", null, ["Findings"])])]);
    [1, 2, 3, 4, 5].forEach(function (p) {
      rub.appendChild(el("tr", null, [el("td", null, [S.badge(p), " " + M.priority_legend[p].label]), el("td", null, [M.priority_legend[p].meaning]), el("td", { class: "num" }, [String(M.priority_totals[p])])]));
    });
    root.appendChild(S.card("Priority rubric (1 = urgent ... 5 = minor)", [rub, el("ol", null, [
      el("li", null, ["Each detector converts its measurement to a base priority with the tiers shown on the ", el("a", { href: "#/smells" }, ["smell pages"]), "."]),
      el("li", null, ["Classes with high fan-in are raised one level; low-confidence and heuristic findings have priority caps."]),
      el("li", null, ["Class risk score = sum of finding weights (P1 = 16, P2 = 8, P3 = 4, P4 = 2, P5 = 1); it only orders classes."])
    ])]));
    root.appendChild(S.card("Limitations - review findings before changing code", [el("ul", null, [
      el("li", null, ["This is static analysis of one local snapshot. Divergent Change and Shotgun Surgery are proxies because the analyzer has no change history."]),
      el("li", null, ["Smell thresholds are heuristics. Review the evidence and acceptance criteria before refactoring."]),
      el("li", null, ["Laravel and Filament conventions can look repetitive to static detectors; framework patterns should be reviewed before extraction."]),
      el("li", null, ["Inheritance depth for framework classes is approximate. CBO and RFC use name-based references; dynamic calls and magic properties are not fully visible."]),
      el("li", null, ["Coupling metrics only include scanned PHP files, not Blade templates, JavaScript, or dependencies in vendor/."]),
      el("li", null, ["The parser is purpose-built. Check reported line ranges in the source when code uses syntax the parser may not model."])
    ])]));
    root.appendChild(S.card("Thresholds used for cell colouring", [el("p", null, Object.keys(M.thresholds).map(function (k) {
      return S.chip(k.toUpperCase() + " " + M.thresholds[k][0] + " / " + M.thresholds[k][1], "m");
    }))]));
  };
})();
