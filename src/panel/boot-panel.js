import { jsx } from "react/jsx-runtime";
import { createRoot } from "react-dom/client";
import { PANEL_REOPEN_FLAG, openPanel, panelBoot, setPanelMounter } from "./controller.js";
import { installTriggers } from "./triggers.js";
import { PanelHost } from "./PanelHost.js";
function bootPanel() {
  const boot = panelBoot();
  let mounted = false;
  setPanelMounter(() => {
    if (mounted) {
      return;
    }
    mounted = true;
    const host = document.createElement("div");
    host.id = "chic-checkout-root";
    host.className = "chic-cart-panel-host";
    document.body.appendChild(host);
    createRoot(host).render(/* @__PURE__ */ jsx(PanelHost, {}));
  });
  installTriggers(boot);
  let reopen = false;
  try {
    reopen = sessionStorage.getItem(PANEL_REOPEN_FLAG) === "1";
    sessionStorage.removeItem(PANEL_REOPEN_FLAG);
  } catch {
  }
  const url = new URL(window.location.href);
  const openParam = boot.openParam ?? "chic-cart";
  if (url.searchParams.get(openParam) === "open") {
    reopen = true;
    url.searchParams.delete(openParam);
    window.history.replaceState(window.history.state, "", url.toString());
  }
  if (reopen) {
    openPanel();
  }
}
export {
  bootPanel
};
