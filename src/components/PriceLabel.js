import { jsxs } from "react/jsx-runtime";
import { priceLabel } from "../lib/taxes.js";
function PriceLabel({ cart, tax }) {
  const label = priceLabel(cart, tax);
  return label ? /* @__PURE__ */ jsxs("small", { className: "chic-price-label", children: [
    " ",
    label
  ] }) : null;
}
export {
  PriceLabel
};
