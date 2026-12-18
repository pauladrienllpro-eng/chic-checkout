import { jsxs, jsx } from "react/jsx-runtime";
import { CartItem } from "./CartItem.js";
import { __, sprintf, _n } from "../../lib/i18n.js";
function CartItemsList({ items, cart, imageSize, onChange, hideHead = false }) {
  const count = items.reduce((sum, item) => sum + item.quantity, 0);
  return /* @__PURE__ */ jsxs("div", { className: "chic-cart-card", children: [
    !hideHead && /* @__PURE__ */ jsxs("div", { className: "chic-cart-card__head", children: [
      /* @__PURE__ */ jsx("h2", { children: __("Your cart") }),
      /* @__PURE__ */ jsx("span", { className: "chic-cart-card__count", children: sprintf(_n("%d item", "%d items", count), count) })
    ] }),
    /* @__PURE__ */ jsx("div", { className: `chic-cart-items chic-cart-items--${imageSize}`, children: items.map((item) => /* @__PURE__ */ jsx(CartItem, { item, cart, onChange }, item.key)) })
  ] });
}
export {
  CartItemsList
};
