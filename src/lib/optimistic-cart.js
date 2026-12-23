import { itemTotal } from "./taxes.js";
function shiftTaxes(cart, key, ratio) {
  const taxes = cart.extensions?.["chic-taxes"];
  const taxed = Number(cart.totals.total_tax) > 0;
  if (!taxes || !taxed && !taxes.display) {
    return cart.extensions;
  }
  const line = taxes.display?.items[key];
  const scaled = line && { total: scale(line.total, ratio), subtotal: scale(line.subtotal, ratio) };
  const display = taxes.display && line && scaled ? {
    ...taxes.display,
    items: { ...taxes.display.items, [key]: scaled },
    subtotal: String(Number(taxes.display.subtotal) + Number(scaled.subtotal) - Number(line.subtotal))
  } : taxes.display;
  return { ...cart.extensions, "chic-taxes": { ...taxes, display, updating: taxed } };
}
function scale(amount, ratio) {
  return String(Math.round(Number(amount) * ratio));
}
function shift(cart, item, ratio) {
  const delta = Number(scale(item.totals.line_total, ratio)) - Number(item.totals.line_total);
  const shown = itemTotal(cart, item);
  return {
    totals: {
      ...cart.totals,
      total_items: String(Number(cart.totals.total_items) + delta),
      total_price: String(Number(cart.totals.total_price) + Number(scale(shown, ratio)) - Number(shown))
    },
    extensions: shiftTaxes(cart, item.key, ratio)
  };
}
function withQuantity(cart, key, quantity) {
  const item = cart.items.find((candidate) => candidate.key === key);
  if (!item || item.quantity === quantity || item.quantity < 1) {
    return cart;
  }
  const ratio = quantity / item.quantity;
  return {
    ...cart,
    items: cart.items.map(
      (candidate) => candidate.key === key ? { ...candidate, quantity, totals: { ...candidate.totals, line_total: scale(item.totals.line_total, ratio) } } : candidate
    ),
    ...shift(cart, item, ratio)
  };
}
function withoutItem(cart, key) {
  const item = cart.items.find((candidate) => candidate.key === key);
  if (!item) {
    return cart;
  }
  return {
    ...cart,
    items: cart.items.filter((candidate) => candidate.key !== key),
    ...shift(cart, item, 0)
  };
}
let latestMutation = 0;
function startMutation() {
  latestMutation += 1;
  return latestMutation;
}
function isLatestMutation(id) {
  return id === latestMutation;
}
let queue = Promise.resolve();
function runSerial(task) {
  const run = queue.then(task, task);
  queue = run.catch(() => void 0);
  return run;
}
export {
  isLatestMutation,
  runSerial,
  startMutation,
  withQuantity,
  withoutItem
};
