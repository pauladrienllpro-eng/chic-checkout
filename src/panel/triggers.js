import { openPanel, loadConfig, notifyThemeCartChanged } from "./controller.js";
import { __ } from "../lib/i18n.js";
const CART_ACTION_PARAMS = ["add-to-cart", "remove_item", "undo_item", "removed_item"];
function normalize(url) {
  try {
    const parsed = new URL(url, window.location.href);
    return parsed.origin + parsed.pathname.replace(/\/+$/, "");
  } catch {
    return "";
  }
}
function installTriggers(boot) {
  const cartPaths = new Set(boot.cartUrls.map(normalize).filter(Boolean));
  const triggerSelector = boot.triggers.filter(Boolean).join(",");
  function isCartTrigger(target) {
    if (!(target instanceof Element) || target.closest("#chic-checkout-root")) {
      return false;
    }
    if (triggerSelector) {
      try {
        if (target.closest(triggerSelector)) {
          return true;
        }
      } catch {
      }
    }
    const link = target.closest("a[href]");
    if (!link || link.target && link.target !== "_self" || link.hasAttribute("download")) {
      return false;
    }
    if (!cartPaths.has(normalize(link.href))) {
      return false;
    }
    const params = new URL(link.href, window.location.href).searchParams;
    return !CART_ACTION_PARAMS.some((param) => params.has(param));
  }
  window.addEventListener(
    "click",
    (event) => {
      if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
      }
      if (!isCartTrigger(event.target)) {
        return;
      }
      event.preventDefault();
      event.stopImmediatePropagation();
      openPanel();
    },
    true
  );
  const prefetch = (event) => {
    if (isCartTrigger(event.target)) {
      loadConfig().catch(() => null);
    }
  };
  window.addEventListener("pointerover", prefetch, { passive: true });
  window.addEventListener("pointerdown", prefetch, { passive: true, capture: true });
  window.addEventListener("focusin", prefetch);
  if (boot.openOnAdd) {
    installAddToCart(boot);
  }
}
function installAddToCart(boot) {
  document.documentElement.classList.add("chic-cart-panel-open-on-add");
  const jq = window.jQuery;
  jq?.(document.body).on("added_to_cart", () => openPanel({ added: true }));
  document.body.addEventListener("wc-blocks_added_to_cart", () => openPanel({ added: true }));
  const bypass = /* @__PURE__ */ new WeakSet();
  document.addEventListener(
    "submit",
    (event) => {
      const form = event.target;
      if (!(form instanceof HTMLFormElement) || !form.matches("form.cart") || bypass.has(form)) {
        return;
      }
      if (form.closest("#chic-checkout-root") || (form.getAttribute("method") ?? "post").toLowerCase() === "get") {
        return;
      }
      const submitter = event.submitter;
      let data;
      try {
        data = submitter ? new FormData(form, submitter) : new FormData(form);
      } catch {
        data = new FormData(form);
      }
      if (submitter?.name === "add-to-cart" && !data.has("add-to-cart")) {
        data.append("add-to-cart", submitter.value);
      }
      const productId = data.get("add-to-cart");
      if (!productId) {
        return;
      }
      event.preventDefault();
      event.stopImmediatePropagation();
      data.delete("add-to-cart");
      data.set("chic_add_to_cart", String(productId));
      const button = submitter ?? form.querySelector(".single_add_to_cart_button");
      button?.classList.add("loading");
      button?.setAttribute("aria-busy", "true");
      clearErrors(form);
      fetch(boot.addUrl, { method: "POST", credentials: "same-origin", body: data }).then((response) => response.json().catch(() => null)).then((json) => {
        if (json?.success) {
          notifyThemeCartChanged();
          openPanel({ added: true });
          return;
        }
        const messages = json?.data?.messages ?? [];
        if (messages.length > 0) {
          showErrors(form, messages);
          return;
        }
        resubmit(form, submitter);
      }).catch(() => resubmit(form, submitter)).finally(() => {
        button?.classList.remove("loading");
        button?.removeAttribute("aria-busy");
      });
    },
    true
  );
  function resubmit(form, submitter) {
    bypass.add(form);
    if (typeof form.requestSubmit === "function") {
      form.requestSubmit(submitter ?? void 0);
    } else {
      form.submit();
    }
  }
}
const ERROR_CLASS = "chic-cart-panel-add-error";
function clearErrors(form) {
  form.parentElement?.querySelectorAll(`.${ERROR_CLASS}`).forEach((node) => node.remove());
}
function showErrors(form, messages) {
  const list = document.createElement("ul");
  list.className = `woocommerce-error ${ERROR_CLASS}`;
  list.setAttribute("role", "alert");
  list.setAttribute("aria-label", __("Impossible d’ajouter ce produit"));
  messages.forEach((message) => {
    const item = document.createElement("li");
    item.textContent = message;
    list.appendChild(item);
  });
  form.parentElement?.insertBefore(list, form);
  list.scrollIntoView({ block: "nearest", behavior: "smooth" });
}
export {
  installTriggers
};
