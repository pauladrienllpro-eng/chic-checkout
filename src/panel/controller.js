import { __ } from "../lib/i18n.js";
const PANEL_REOPEN_FLAG = "chic_cart_panel_reopen";
let state = { open: false, config: null, cartVersion: 0, announce: "" };
const listeners = /* @__PURE__ */ new Set();
function getPanelState() {
  return state;
}
function subscribePanel(listener) {
  listeners.add(listener);
  return () => {
    listeners.delete(listener);
  };
}
function setState(patch) {
  state = { ...state, ...patch };
  listeners.forEach((listener) => listener());
}
function panelBoot() {
  return window.chicCartPanel;
}
let configRequest = null;
function loadConfig() {
  if (configRequest) {
    return configRequest;
  }
  configRequest = fetch(panelBoot().configUrl, { method: "POST", credentials: "same-origin" }).then((response) => response.json()).then((json) => {
    if (!json?.success || !json.data) {
      throw new Error("[chic-checkout] config du side panel indisponible");
    }
    window.chicCheckout = json.data;
    setState({ config: json.data });
    return json.data;
  });
  configRequest.catch(() => {
    configRequest = null;
  });
  return configRequest;
}
let mountPanel = null;
function setPanelMounter(mount) {
  mountPanel = mount;
}
function openPanel(options = {}) {
  mountPanel?.();
  setState({
    open: true,
    // Panier déjà chargé : il a pu changer depuis (ajout, mini-panier du thème).
    cartVersion: state.config ? state.cartVersion + 1 : state.cartVersion,
    announce: options.added ? __("Article ajouté au panier") : ""
  });
  loadConfig().catch(() => {
    window.location.href = panelBoot().fallbackUrl ?? panelBoot().cartUrls[0];
  });
}
let closeInterceptor = null;
function setCloseInterceptor(interceptor) {
  closeInterceptor = interceptor;
}
function closePanel() {
  if (closeInterceptor?.()) {
    return;
  }
  forceClosePanel();
}
function forceClosePanel() {
  setState({ open: false, announce: "" });
}
let themeRefreshTimer = 0;
function notifyThemeCartChanged() {
  window.clearTimeout(themeRefreshTimer);
  themeRefreshTimer = window.setTimeout(() => {
    const jq = window.jQuery;
    jq?.(document.body).trigger("wc_fragment_refresh");
    window.dispatchEvent(new CustomEvent("wc-blocks_store_sync_required", { detail: { type: "from_@wordpress/data" } }));
    const data = window.wp?.data;
    try {
      data?.dispatch?.("wc/store/cart")?.invalidateResolutionForStore?.();
    } catch {
    }
  }, 300);
}
export {
  PANEL_REOPEN_FLAG,
  closePanel,
  forceClosePanel,
  getPanelState,
  loadConfig,
  notifyThemeCartChanged,
  openPanel,
  panelBoot,
  setCloseInterceptor,
  setPanelMounter,
  subscribePanel
};
