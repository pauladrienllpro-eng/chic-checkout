import { jsx, Fragment, jsxs } from "react/jsx-runtime";
import { decodeHtmlEntities } from "../lib/text.js";
function TotalsRows({ rows, className }) {
  return /* @__PURE__ */ jsx(Fragment, { children: rows.map((row, index) => /* @__PURE__ */ jsxs("div", { className, children: [
    /* @__PURE__ */ jsx("span", { children: decodeHtmlEntities(row.label) }),
    /* @__PURE__ */ jsx("span", { children: row.value })
  ] }, `${index}-${row.label}`)) });
}
export {
  TotalsRows
};
