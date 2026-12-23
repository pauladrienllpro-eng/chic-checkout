import { jsxs, jsx, Fragment } from "react/jsx-runtime";
import { useState, useRef, useEffect, useMemo } from "react";
import { useConfig } from "../lib/config.js";
import "../lib/optimistic-cart.js";
import { useCart } from "../hooks/useCart.js";
import { useSheetTransition, trapFocus } from "../hooks/useSheetTransition.js";
import { toNumericAmount, formatMoney } from "../lib/money.js";
import { itemTotal, itemSubtotal, subtotal, couponDiscount, feeRows, taxRows, PENDING_AMOUNT, totalUpdating, includedTaxNote } from "../lib/taxes.js";
import { TotalsRows } from "../components/TotalsRows.js";
import { PriceLabel } from "../components/PriceLabel.js";
import { safeGetItem, safeSetItem } from "../lib/storage.js";
import { initStats } from "../lib/stats.js";
import { __, _x, sprintf } from "../lib/i18n.js";
import { CartItemsList } from "../components/cart/CartItemsList.js";
import { useIsMobile } from "../components/cart/GiftMessage.js";
import "react-dom";
import { UpsellCarousel } from "../components/cart/UpsellCarousel.js";
import { PromoCode } from "../components/cart/PromoCode.js";
import "@stripe/stripe-js";
import { EXPRESS_LOGIN_FLAG, LoginBody } from "../components/cart/LoginSheet.js";
import { CartExpirationBanner } from "../components/cart/CartExpirationBanner.js";
import { AccountChip } from "../components/cart/AccountChip.js";
import { ContactBubble } from "../components/ContactBubble.js";
import { ButtonSpinner } from "../components/ButtonSpinner.js";
import { setCloseInterceptor, closePanel, notifyThemeCartChanged, PANEL_REOPEN_FLAG, forceClosePanel } from "./controller.js";
import { CloseIcon } from "./PanelHost.js";
const DEFAULT_ORDER = ["packaging", "gift_message", "gift_carousel", "upsell"];
const NUDGE_STORAGE_KEY = "chic-cart-panel-nudge-seen";
function readableOn(hex) {
  const [r, g, b] = [1, 3, 5].map((i) => {
    const c = parseInt(hex.slice(i, i + 2), 16) / 255;
    return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
  });
  return 0.2126 * r + 0.7152 * g + 0.0722 * b > 0.4 ? "#0c0a09" : "#ffffff";
}
const SUB_THEN_PANEL_MS = 180;
const nudgeLabels = () => ({
  packaging: __("gift wrapping"),
  gift_message: __("gift message"),
  gift_carousel: __("free gift"),
  promo: __("promo code"),
  upsell: __("suggestions")
});
function ChevronIcon({ direction = "right" }) {
  const d = direction === "right" ? "m9 6 6 6-6 6" : direction === "left" ? "m15 6-6 6 6 6" : "m6 9 6 6 6-6";
  return /* @__PURE__ */ jsx("svg", { viewBox: "0 0 24 24", width: "18", height: "18", fill: "none", "aria-hidden": "true", children: /* @__PURE__ */ jsx("path", { d, stroke: "currentColor", strokeWidth: "1.6", strokeLinecap: "round", strokeLinejoin: "round" }) });
}
const OPTION_ICONS = {
  packaging: /* @__PURE__ */ jsxs("svg", { viewBox: "0 0 24 24", width: "20", height: "20", fill: "none", "aria-hidden": "true", children: [
    /* @__PURE__ */ jsx("rect", { x: "3.5", y: "8", width: "17", height: "12.5", rx: "1.5", stroke: "currentColor", strokeWidth: "1.5" }),
    /* @__PURE__ */ jsx(
      "path",
      {
        d: "M3.5 12h17M12 8v12.5M12 8c-1.5-3-5-3.5-5-1.2C7 8 9.5 8 12 8Zm0 0c1.5-3 5-3.5 5-1.2C17 8 14.5 8 12 8Z",
        stroke: "currentColor",
        strokeWidth: "1.5",
        strokeLinejoin: "round"
      }
    )
  ] }),
  gift_message: /* @__PURE__ */ jsxs("svg", { viewBox: "0 0 24 24", width: "20", height: "20", fill: "none", "aria-hidden": "true", children: [
    /* @__PURE__ */ jsx("rect", { x: "3.5", y: "5.5", width: "17", height: "13", rx: "1.5", stroke: "currentColor", strokeWidth: "1.5" }),
    /* @__PURE__ */ jsx("path", { d: "m4 6.5 8 6 8-6", stroke: "currentColor", strokeWidth: "1.5", strokeLinejoin: "round" })
  ] }),
  gift_carousel: /* @__PURE__ */ jsx("svg", { viewBox: "0 0 24 24", width: "20", height: "20", fill: "none", "aria-hidden": "true", children: /* @__PURE__ */ jsx(
    "path",
    {
      d: "M12 3.5 14.4 8.4l5.4.8-3.9 3.8.9 5.4L12 15.9l-4.8 2.5.9-5.4-3.9-3.8 5.4-.8L12 3.5Z",
      stroke: "currentColor",
      strokeWidth: "1.5",
      strokeLinejoin: "round"
    }
  ) }),
  promo: /* @__PURE__ */ jsxs("svg", { viewBox: "0 0 24 24", width: "20", height: "20", fill: "none", "aria-hidden": "true", children: [
    /* @__PURE__ */ jsx(
      "path",
      {
        d: "M3.5 12.2V4.5a1 1 0 0 1 1-1h7.7l8.3 8.3a1 1 0 0 1 0 1.4l-7.3 7.3a1 1 0 0 1-1.4 0L3.5 12.2Z",
        stroke: "currentColor",
        strokeWidth: "1.5",
        strokeLinejoin: "round"
      }
    ),
    /* @__PURE__ */ jsx("circle", { cx: "8", cy: "8", r: "1.4", fill: "currentColor" })
  ] }),
  upsell: /* @__PURE__ */ jsxs("svg", { viewBox: "0 0 24 24", width: "20", height: "20", fill: "none", "aria-hidden": "true", children: [
    /* @__PURE__ */ jsx("rect", { x: "3.5", y: "3.5", width: "7", height: "7", rx: "1", stroke: "currentColor", strokeWidth: "1.5" }),
    /* @__PURE__ */ jsx("rect", { x: "13.5", y: "3.5", width: "7", height: "7", rx: "1", stroke: "currentColor", strokeWidth: "1.5" }),
    /* @__PURE__ */ jsx("rect", { x: "3.5", y: "13.5", width: "7", height: "7", rx: "1", stroke: "currentColor", strokeWidth: "1.5" }),
    /* @__PURE__ */ jsx("path", { d: "M17 13.5v7M13.5 17h7", stroke: "currentColor", strokeWidth: "1.5", strokeLinecap: "round" })
  ] })
};
function readFlag(key) {
  try {
    return sessionStorage.getItem(key) === "1";
  } catch {
    return false;
  }
}
function CartPanel({ cartVersion, visible }) {
  const config = useConfig();
  const panel = config.cartPanel ?? {
    nudge: true,
    expressDisplay: "list"
  };
  useIsMobile();
  const upsellLeft = panel.upsellPosition === "left";
  const { cart, setCart: storeCart, refresh, loading } = useCart();
  const [sub, setSub] = useState(null);
  const [shownSub, setShownSub] = useState(null);
  const subTransition = useSheetTransition(sub !== null);
  const panelRef = useRef(null);
  const subRef = useRef(null);
  const closeRef = useRef(null);
  const subBackRef = useRef(null);
  const bodyRef = useRef(null);
  const optionsRef = useRef(null);
  const [isNavigating, setIsNavigating] = useState(false);
  useEffect(() => initStats("cart"), []);
  function setCart(updated) {
    storeCart(updated);
    notifyThemeCartChanged();
  }
  useEffect(() => {
    if (cartVersion > 0) {
      refresh();
    }
  }, [cartVersion, refresh]);
  useEffect(() => {
    if (cart) {
      config.initialCart = cart;
    }
  }, [cart, config]);
  useEffect(() => {
    if (sub) {
      setShownSub(sub);
    }
  }, [sub]);
  useEffect(() => {
    if (subTransition.visible) {
      subRef.current?.focus({ preventScroll: true });
    }
  }, [subTransition.visible]);
  const subOpenRef = useRef(false);
  subOpenRef.current = sub !== null;
  useEffect(() => {
    setCloseInterceptor(() => {
      if (!subOpenRef.current) {
        return false;
      }
      setSub(null);
      window.setTimeout(forceClosePanel, SUB_THEN_PANEL_MS);
      return true;
    });
    return () => setCloseInterceptor(null);
  }, []);
  const sideRef = useRef(null);
  useEffect(() => {
    if (panelRef.current) {
      panelRef.current.inert = sub !== null;
    }
    if (sideRef.current) {
      sideRef.current.inert = sub !== null;
    }
  }, [sub]);
  useEffect(() => {
    if (visible) {
      panelRef.current?.focus({ preventScroll: true });
    }
  }, [visible]);
  const packagingIds = useMemo(
    () => /* @__PURE__ */ new Set([]),
    [config]
  );
  const giftIds = useMemo(
    () => /* @__PURE__ */ new Set([]),
    [config]
  );
  const isEmpty = cart !== null && cart.items.length === 0;
  const regularItems = cart?.items.filter((item) => !packagingIds.has(item.id) && !giftIds.has(item.id)) ?? [];
  const packagingItem = cart?.items.find((item) => packagingIds.has(item.id)) ?? null;
  const giftItem = cart?.items.find((item) => giftIds.has(item.id)) ?? null;
  const itemCount = regularItems.reduce((sum, item) => sum + item.quantity, 0);
  const packagingExtension = void 0;
  const [packagingNotice, setPackagingNotice] = useState("");
  useEffect(() => {
  }, [packagingExtension?.removed]);
  const merchandiseSubtotalMinor = regularItems.reduce((sum, item) => sum + Number(item.totals.line_total), 0);
  const merchandiseSubtotal = cart ? toNumericAmount(String(merchandiseSubtotalMinor), cart.totals.currency_minor_unit) : 0;
  cart ? toNumericAmount(String(regularItems.reduce((sum, item) => sum + Number(itemTotal(cart, item)), 0)), cart.totals.currency_minor_unit) : 0;
  const [giftMessage, setGiftMessage] = useState(null);
  const giftState = giftMessage ?? {
    enabled: false,
    message: ""
  };
  const upsellVisible = useMemo(() => {
    if (!cart || !config.cartUpsell.enabled) {
      return [];
    }
    const inCart = new Set(cart.items.map((item) => item.id));
    return config.cartUpsell.products.filter((product) => !inCart.has(product.id)).slice(0, config.cartUpsell.maxCount);
  }, [cart, config]);
  const order = [...DEFAULT_ORDER];
  if (config.cartPromoCodeEnabled) {
    const upsellIndex = order.indexOf("upsell");
    order.splice(upsellIndex < 0 ? order.length : upsellIndex, 0, "promo");
  }
  function optionAvailable(key) {
    switch (key) {
      case "packaging":
        return false;
      case "gift_message":
        return false;
      case "gift_carousel":
        return false;
      case "promo":
        return config.cartPromoCodeEnabled;
      case "upsell":
        return false;
      default:
        return false;
    }
  }
  const options = order.filter(optionAvailable);
  const [giftSheetOpen, setGiftSheetOpen] = useState(false);
  function openOption(key) {
    setSub(key);
  }
  function optionTitle(key) {
    switch (key) {
      case "packaging":
        return __("Gift wrapping");
      case "gift_message":
        return __("Gift message");
      case "gift_carousel":
        return config.cartGiftCarousel?.title || __("Free gift");
      case "promo":
        return __("Promo code");
      case "upsell":
        return config.cartUpsell.title || __("You may also like");
    }
  }
  function optionSummary(key) {
    if (!cart) {
      return "";
    }
    switch (key) {
      case "packaging": {
        if (packagingNotice) {
          return packagingNotice;
        }
        if (!packagingItem) {
          return __("Choose a packaging");
        }
        const price = Number(itemSubtotal(cart, packagingItem));
        return `${packagingItem.name} · ${price === 0 ? __("Free") : formatMoney(String(price), cart.totals)}`;
      }
      case "gift_message":
        if (!giftState.enabled) {
          return __("Add a message");
        }
        return giftState.message.trim() ? sprintf(_x("“%s”", "quoted text"), giftState.message.trim()) : __("Blank card");
      case "gift_carousel": {
        if (giftItem) {
          return giftItem.name;
        }
        const threshold = config.cartGiftCarousel?.threshold ?? 0;
        if (merchandiseSubtotal >= threshold) {
          return __("Choose your gift");
        }
        const remaining = formatMoney(
          String(Math.round((threshold - merchandiseSubtotal) * 10 ** cart.totals.currency_minor_unit)),
          cart.totals
        );
        return sprintf(__("%s more to unlock it"), remaining);
      }
      case "promo":
        return cart.coupons.length > 0 ? cart.coupons.map((coupon) => coupon.code.toUpperCase()).join(", ") : __("Add a code");
      case "upsell":
        return __("See all");
    }
  }
  const packagingMinor = cart && packagingItem ? Number(itemSubtotal(cart, packagingItem)) : 0;
  const subtotalMinor = cart ? Number(subtotal(cart)) - packagingMinor : 0;
  const discountMinor = cart ? cart.coupons.reduce((sum, coupon) => sum + Number(couponDiscount(cart, coupon)), 0) : 0;
  const totalMinor = cart ? Number(cart.totals.total_price) - Number(cart.totals.total_shipping || 0) - Number(cart.totals.total_shipping_tax || 0) : 0;
  const express = void 0;
  const hasExpress = Boolean(express);
  const expressAsButton = hasExpress && panel.expressDisplay === "button";
  panel.expressBtnStyle === "custom" && /^#[0-9a-f]{6}$/i.test(panel.expressBtnColor ?? "") ? {
    "--chic-express-bg": panel.expressBtnColor,
    "--chic-express-fg": readableOn(panel.expressBtnColor)
  } : void 0;
  (panel.expressLogos ?? ["applepay", "googlepay", "paypal"]).filter(
    (logo) => logo === "applepay" && express?.applePay || logo === "googlepay" && express?.googlePay || logo === "paypal" && express?.paypal
  );
  const [loggedInNotice] = useState(() => {
    if (!expressAsButton || !readFlag(EXPRESS_LOGIN_FLAG)) {
      return false;
    }
    try {
      sessionStorage.removeItem(EXPRESS_LOGIN_FLAG);
    } catch {
    }
    return Boolean(config.account?.loggedIn);
  });
  function rememberReopen() {
    try {
      sessionStorage.setItem(PANEL_REOPEN_FLAG, "1");
    } catch {
    }
  }
  const [nudge, setNudge] = useState(null);
  const nudgeShownRef = useRef(false);
  function dismissNudge() {
    if (nudgeShownRef.current) {
      safeSetItem(NUDGE_STORAGE_KEY, "1");
    }
    setNudge(null);
  }
  useEffect(() => {
    if (!panel.nudge || !visible || !cart || isEmpty || options.length === 0 || safeGetItem(NUDGE_STORAGE_KEY) === "1") {
      return;
    }
    const timer = window.setTimeout(() => {
      const body = bodyRef.current;
      const section = optionsRef.current;
      if (!body || !section || body.scrollHeight <= body.clientHeight + 8) {
        return;
      }
      const fold = body.scrollTop + body.clientHeight;
      const hidden = Array.from(section.querySelectorAll("[data-option]")).filter((row) => row.offsetTop + row.offsetHeight / 2 > fold).map((row) => row.dataset.option);
      if (hidden.length === 0) {
        return;
      }
      nudgeShownRef.current = true;
      setNudge(hidden.map((key) => nudgeLabels()[key]));
    }, 500);
    return () => window.clearTimeout(timer);
  }, [visible, cart?.items.length, options.length]);
  useEffect(
    () => () => {
      if (nudgeShownRef.current) {
        safeSetItem(NUDGE_STORAGE_KEY, "1");
      }
    },
    []
  );
  function nudgeText(labels) {
    const shown = labels.slice(0, 2).join(", ");
    return sprintf(__("Further down: %s"), `${shown}${labels.length > 2 ? "…" : ""}`);
  }
  function onKeyDown(event) {
    if (event.key === "Escape" && event.target.closest?.(".chic-contact-popup")) {
      return;
    }
    if (event.key === "Escape") {
      event.stopPropagation();
      if (sub) {
        setSub(null);
      } else {
        closePanel();
      }
      return;
    }
    trapFocus(event, sub ? subRef.current : panelRef.current);
  }
  function subTitle(key) {
    if (key === "express") {
      return __("Express checkout");
    }
    if (key === "login-express" || key === "login-account") {
      return _x("Sign in", "sign-in window title");
    }
    return optionTitle(key);
  }
  function renderSub(key) {
    if (!cart) {
      return null;
    }
    if (key !== "promo" && key !== "upsell" && key !== "login-account" && key !== "login-express") {
      return null;
    }
    switch (key) {
      case "packaging":
        return null;
      case "gift_message":
        return null;
      case "gift_carousel":
        return null;
      case "promo":
        return /* @__PURE__ */ jsx(PromoCode, { cart, onChange: setCart, startEditing: true });
      case "upsell":
        return /* @__PURE__ */ jsx(
          UpsellCarousel,
          {
            title: config.cartUpsell.title,
            products: config.cartUpsell.products,
            cart,
            maxCount: config.cartUpsell.maxCount,
            showToast: true,
            onChange: setCart
          }
        );
      case "express":
        return null;
      case "login-express":
      case "login-account":
        return /* @__PURE__ */ jsx("div", { className: "chic-login-sheet", children: /* @__PURE__ */ jsx(
          LoginBody,
          {
            reason: key === "login-express" ? "express" : "account",
            onClose: () => setSub(null),
            onIntent: rememberReopen
          }
        ) });
    }
  }
  const withValidate = shownSub !== null && !["express", "login-express", "login-account"].includes(shownSub);
  const titleId = "chic-cart-panel-title";
  return /* @__PURE__ */ jsxs(
    "div",
    {
      className: `chic-cart-panel__frame ${panel.itemTiles ? "chic-cart-panel__frame--tiles" : ""} ${upsellLeft && upsellVisible.length > 0 ? "has-side-upsell" : ""}`,
      onKeyDown,
      children: [
        upsellLeft && cart && !isEmpty && upsellVisible.length > 0 && /* @__PURE__ */ jsx(
          "aside",
          {
            className: `chic-cart-panel__side ${sub ? "has-sub" : ""}`,
            "aria-label": config.cartUpsell.title,
            ref: sideRef,
            children: /* @__PURE__ */ jsx(
              UpsellCarousel,
              {
                title: config.cartUpsell.title,
                products: config.cartUpsell.products,
                cart,
                maxCount: config.cartUpsell.maxCount,
                showToast: false,
                layout: "column",
                addIcon: panel.upsellIcon ?? "plus",
                onChange: setCart
              }
            )
          }
        ),
        /* @__PURE__ */ jsxs(
          "aside",
          {
            ref: panelRef,
            className: `chic-cart-panel__panel ${sub ? "has-sub" : ""}`,
            role: "dialog",
            "aria-modal": "true",
            "aria-labelledby": titleId,
            tabIndex: -1,
            "aria-busy": loading || void 0,
            children: [
              /* @__PURE__ */ jsxs("header", { className: "chic-cart-panel__head", children: [
                /* @__PURE__ */ jsxs("h2", { className: "chic-cart-panel__title", id: titleId, children: [
                  __("Your cart"),
                  itemCount > 0 && /* @__PURE__ */ jsxs("span", { className: "chic-cart-panel__count", children: [
                    " (",
                    itemCount,
                    ")"
                  ] })
                ] }),
                config.contactChannels.length > 0 && /* @__PURE__ */ jsx("span", { className: "chic-cart-panel__contact", children: /* @__PURE__ */ jsx(
                  ContactBubble,
                  {
                    style: config.contactStyle,
                    label: config.contactLabel,
                    iconUrl: "",
                    popupTitle: config.contactPopupTitle,
                    popupText: config.contactPopupText,
                    channels: config.contactChannels
                  }
                ) }),
                config.account && config.login && /* @__PURE__ */ jsx("span", { className: "chic-cart-panel__account", children: /* @__PURE__ */ jsx(AccountChip, { onLogin: () => setSub("login-account") }) }),
                /* @__PURE__ */ jsx(
                  "button",
                  {
                    ref: closeRef,
                    type: "button",
                    className: "chic-cart-panel__icon-btn",
                    onClick: closePanel,
                    "aria-label": __("Close the cart"),
                    children: /* @__PURE__ */ jsx(CloseIcon, {})
                  }
                )
              ] }),
              /* @__PURE__ */ jsxs("div", { className: "chic-cart-panel__scroll", children: [
                /* @__PURE__ */ jsxs(
                  "div",
                  {
                    className: "chic-cart-panel__body",
                    ref: bodyRef,
                    onScroll: (event) => {
                      if (nudge && event.currentTarget.scrollTop > 8) {
                        dismissNudge();
                      }
                    },
                    children: [
                      false,
                      cart && !isEmpty && config.cartExpirationMessage && /* @__PURE__ */ jsx(CartExpirationBanner, { message: config.cartExpirationMessage, items: cart.items, onExpire: refresh }),
                      false,
                      !cart && /* @__PURE__ */ jsxs("div", { className: "chic-cart-panel__loading", role: "status", children: [
                        /* @__PURE__ */ jsx("span", { className: "chic-cart-panel__spinner", "aria-hidden": "true" }),
                        /* @__PURE__ */ jsx("span", { className: "chic-sr-only", children: __("Loading the cart") })
                      ] }),
                      isEmpty && /* @__PURE__ */ jsxs("div", { className: "chic-cart-panel__empty", children: [
                        /* @__PURE__ */ jsx("p", { className: "chic-cart-panel__empty-title", children: __("Your cart is empty") }),
                        /* @__PURE__ */ jsx("p", { children: config.emptyCartText || __("Your cart is currently empty.") }),
                        /* @__PURE__ */ jsx("button", { type: "button", className: "chic-cta-btn", onClick: closePanel, children: __("Continue shopping") })
                      ] }),
                      cart && !isEmpty && /* @__PURE__ */ jsxs(Fragment, { children: [
                        /* @__PURE__ */ jsx(
                          CartItemsList,
                          {
                            hideHead: true,
                            items: regularItems,
                            cart,
                            imageSize: "md",
                            onChange: setCart
                          }
                        ),
                        options.length > 0 && /* @__PURE__ */ jsx("section", { className: "chic-cart-panel__options", ref: optionsRef, "aria-label": __("Options"), children: options.map((key) => /* @__PURE__ */ jsxs(
                          "button",
                          {
                            type: "button",
                            className: "chic-panel-row",
                            "data-option": key,
                            onClick: () => openOption(key),
                            children: [
                              /* @__PURE__ */ jsx("span", { className: "chic-panel-row__icon", children: OPTION_ICONS[key] }),
                              /* @__PURE__ */ jsxs("span", { className: "chic-panel-row__text", children: [
                                /* @__PURE__ */ jsx("span", { className: "chic-panel-row__title", children: optionTitle(key) }),
                                /* @__PURE__ */ jsx(
                                  "span",
                                  {
                                    className: `chic-panel-row__value ${key === "packaging" && packagingNotice ? "is-warning" : ""}`,
                                    children: optionSummary(key)
                                  }
                                )
                              ] }),
                              key === "upsell" && /* @__PURE__ */ jsx("span", { className: "chic-panel-row__thumbs", "aria-hidden": "true", children: upsellVisible.slice(0, 3).map(
                                (product) => product.image ? /* @__PURE__ */ jsx("img", { src: product.image, alt: "", loading: "lazy" }, product.id) : null
                              ) }),
                              /* @__PURE__ */ jsx(ChevronIcon, {})
                            ]
                          },
                          key
                        )) }),
                        /* @__PURE__ */ jsxs("section", { className: "chic-cart-panel__summary", "aria-label": __("Summary"), children: [
                          /* @__PURE__ */ jsxs("div", { className: "chic-summary-row", children: [
                            /* @__PURE__ */ jsx("span", { children: __("Subtotal") }),
                            /* @__PURE__ */ jsxs("span", { children: [
                              formatMoney(String(subtotalMinor), cart.totals),
                              /* @__PURE__ */ jsx(PriceLabel, { cart, tax: cart.totals.total_items_tax })
                            ] })
                          ] }),
                          false,
                          discountMinor > 0 && /* @__PURE__ */ jsxs("div", { className: "chic-summary-row is-discount", children: [
                            /* @__PURE__ */ jsx("span", { children: __("Discount") }),
                            /* @__PURE__ */ jsxs("span", { children: [
                              "-",
                              formatMoney(String(discountMinor), cart.totals)
                            ] })
                          ] }),
                          /* @__PURE__ */ jsx(TotalsRows, { rows: feeRows(cart), className: "chic-summary-row" }),
                          /* @__PURE__ */ jsx(TotalsRows, { rows: taxRows(cart, false), className: "chic-summary-row" }),
                          cart.needs_shipping && /* @__PURE__ */ jsx("p", { className: "chic-summary-note", children: __("Shipping calculated at the next step.") }),
                          false
                        ] }),
                        false,
                        upsellVisible.length > 0 && /* @__PURE__ */ jsx("div", { className: `chic-cart-panel__upsell ${upsellLeft ? "chic-cart-panel__upsell--fallback" : ""}`, children: /* @__PURE__ */ jsx(
                          UpsellCarousel,
                          {
                            title: config.cartUpsell.title,
                            products: config.cartUpsell.products,
                            cart,
                            maxCount: config.cartUpsell.maxCount,
                            showToast: false,
                            onChange: setCart
                          }
                        ) })
                      ] })
                    ]
                  }
                ),
                false,
                nudge && /* @__PURE__ */ jsxs(
                  "button",
                  {
                    type: "button",
                    className: "chic-cart-panel__nudge",
                    onClick: () => {
                      optionsRef.current?.scrollIntoView({
                        behavior: window.matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth",
                        block: "start"
                      });
                      dismissNudge();
                    },
                    children: [
                      nudgeText(nudge),
                      /* @__PURE__ */ jsx(ChevronIcon, { direction: "down" })
                    ]
                  }
                )
              ] }),
              cart && !isEmpty && // Seuls le total et le bouton restent fixés en bas : le reste du résumé défile
              // avec le panier, sinon le contenu n'a plus de place sur un écran bas.
              /* @__PURE__ */ jsxs("footer", { className: "chic-cart-panel__foot", children: [
                /* @__PURE__ */ jsxs("div", { className: "chic-summary-row is-total", children: [
                  /* @__PURE__ */ jsx("span", { children: __("Total") }),
                  /* @__PURE__ */ jsx("span", { children: totalUpdating(cart) ? PENDING_AMOUNT : formatMoney(String(totalMinor), cart.totals) })
                ] }),
                includedTaxNote(cart, false) && /* @__PURE__ */ jsx("p", { className: "chic-included-tax", children: includedTaxNote(cart, false) }),
                /* @__PURE__ */ jsx("div", { className: "chic-cart-panel__actions", children: /* @__PURE__ */ jsx(
                  "a",
                  {
                    className: "chic-cta-btn",
                    href: config.checkoutUrl,
                    "aria-disabled": isNavigating,
                    onClick: (event) => {
                      if (isNavigating) {
                        event.preventDefault();
                        return;
                      }
                      setIsNavigating(true);
                    },
                    children: isNavigating ? /* @__PURE__ */ jsx(ButtonSpinner, { label: __("Proceed to payment") }) : __("Proceed to payment")
                  }
                ) }),
                false
              ] }),
              /* @__PURE__ */ jsx("div", { className: "chic-cart-panel__dim", "aria-hidden": "true", onClick: () => setSub(null) })
            ]
          }
        ),
        subTransition.mounted && shownSub && /* @__PURE__ */ jsxs(
          "div",
          {
            ref: subRef,
            className: `chic-cart-panel__sub ${subTransition.visible ? "is-open" : ""}`,
            role: "dialog",
            "aria-modal": "true",
            "aria-label": subTitle(shownSub),
            tabIndex: -1,
            children: [
              /* @__PURE__ */ jsx("span", { className: "chic-cart-panel__grabber", "aria-hidden": "true" }),
              /* @__PURE__ */ jsxs("header", { className: "chic-cart-panel__head", children: [
                /* @__PURE__ */ jsx(
                  "button",
                  {
                    ref: subBackRef,
                    type: "button",
                    className: "chic-cart-panel__icon-btn",
                    onClick: () => setSub(null),
                    "aria-label": __("Back to cart"),
                    children: /* @__PURE__ */ jsx(ChevronIcon, { direction: "left" })
                  }
                ),
                /* @__PURE__ */ jsx("h2", { className: "chic-cart-panel__title", children: subTitle(shownSub) }),
                /* @__PURE__ */ jsx(
                  "button",
                  {
                    type: "button",
                    className: "chic-cart-panel__icon-btn",
                    onClick: closePanel,
                    "aria-label": __("Close the cart"),
                    children: /* @__PURE__ */ jsx(CloseIcon, {})
                  }
                )
              ] }),
              /* @__PURE__ */ jsx("div", { className: `chic-cart-panel__body chic-cart-panel__sub-body chic-cart-panel__sub-body--${shownSub}`, children: renderSub(shownSub) }),
              withValidate && /* @__PURE__ */ jsx("footer", { className: "chic-cart-panel__foot", children: /* @__PURE__ */ jsx("button", { type: "button", className: "chic-cta-btn", onClick: () => setSub(null), children: _x("Confirm", "side panel") }) })
            ]
          }
        )
      ]
    }
  );
}
export {
  CartPanel
};
