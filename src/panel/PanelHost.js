var __defProp = Object.defineProperty;
var __defNormalProp = (obj, key, value) => key in obj ? __defProp(obj, key, { enumerable: true, configurable: true, writable: true, value }) : obj[key] = value;
var __publicField = (obj, key, value) => __defNormalProp(obj, typeof key !== "symbol" ? key + "" : key, value);
import { jsxs, jsx } from "react/jsx-runtime";
import { useSyncExternalStore, Component, useEffect } from "react";
import { subscribePanel, getPanelState, closePanel, panelBoot } from "./controller.js";
import { CartPanel } from "./CartPanel.js";
import { computeColors, styleMode, ConfigProvider } from "../lib/config.js";
import { useSheetTransition } from "../hooks/useSheetTransition.js";
import { __ } from "../lib/i18n.js";
class PanelErrorBoundary extends Component {
  constructor() {
    super(...arguments);
    __publicField(this, "state", { failed: false });
  }
  static getDerivedStateFromError() {
    return { failed: true };
  }
  componentDidCatch(error) {
    console.error("[chic-checkout] side panel :", error);
    window.location.href = panelBoot().fallbackUrl ?? panelBoot().cartUrls[0];
  }
  render() {
    return this.state.failed ? null : this.props.children;
  }
}
function CloseIcon() {
  return /* @__PURE__ */ jsx("svg", { viewBox: "0 0 24 24", width: "20", height: "20", fill: "none", "aria-hidden": "true", children: /* @__PURE__ */ jsx("path", { d: "M6 6l12 12M18 6 6 18", stroke: "currentColor", strokeWidth: "1.6", strokeLinecap: "round" }) });
}
function PanelLoading() {
  useEffect(() => {
    const onKey = (event) => {
      if (event.key === "Escape") {
        closePanel();
      }
    };
    document.addEventListener("keydown", onKey);
    return () => document.removeEventListener("keydown", onKey);
  }, []);
  return /* @__PURE__ */ jsxs("aside", { className: "chic-cart-panel__panel", role: "dialog", "aria-modal": "true", "aria-label": __("Votre panier"), "aria-busy": "true", children: [
    /* @__PURE__ */ jsxs("header", { className: "chic-cart-panel__head", children: [
      /* @__PURE__ */ jsx("h2", { className: "chic-cart-panel__title", children: __("Votre panier") }),
      /* @__PURE__ */ jsx("button", { type: "button", className: "chic-cart-panel__icon-btn", onClick: closePanel, "aria-label": __("Fermer le panier"), children: /* @__PURE__ */ jsx(CloseIcon, {}) })
    ] }),
    /* @__PURE__ */ jsxs("div", { className: "chic-cart-panel__loading", role: "status", children: [
      /* @__PURE__ */ jsx("span", { className: "chic-cart-panel__spinner", "aria-hidden": "true" }),
      /* @__PURE__ */ jsx("span", { className: "chic-sr-only", children: __("Chargement du panier") })
    ] })
  ] });
}
function PanelHost() {
  const state = useSyncExternalStore(subscribePanel, getPanelState);
  const { mounted, visible } = useSheetTransition(state.open);
  const boot = panelBoot();
  const settings = state.config?.cartPanel ?? boot;
  if (!mounted) {
    return null;
  }
  const colors = state.config ? computeColors(state.config) : null;
  const mode = state.config ? styleMode(state.config) : "theme";
  return /* @__PURE__ */ jsxs(
    "div",
    {
      className: [
        "chic-checkout",
        "chic-cart-panel",
        `chic-checkout--${mode}`,
        `chic-checkout--fields-${state.config?.fieldStyle ?? "boxed"}`,
        `chic-cart-panel--${settings.style}`,
        `chic-cart-panel--backdrop-${settings.backdrop}`,
        visible ? "is-open" : ""
      ].join(" "),
      style: {
        "--chic-panel-width": `${settings.width}px`,
        ...colors ? { "--chic-accent": colors.accent, "--chic-bg": colors.bg, "--chic-cta": colors.cta } : {}
      },
      children: [
        /* @__PURE__ */ jsx("div", { className: "chic-cart-panel__backdrop", onClick: closePanel, "aria-hidden": "true" }),
        state.config ? /* @__PURE__ */ jsx(ConfigProvider, { config: state.config, children: /* @__PURE__ */ jsx(PanelErrorBoundary, { children: /* @__PURE__ */ jsx(CartPanel, { cartVersion: state.cartVersion, visible }) }) }) : /* @__PURE__ */ jsx(PanelLoading, {}),
        /* @__PURE__ */ jsx("div", { className: "chic-sr-only", role: "status", "aria-live": "polite", children: visible ? state.announce : "" })
      ]
    }
  );
}
export {
  CloseIcon,
  PanelHost
};
