import { formatMoney } from "./money.js";
import { sprintf, __ } from "./i18n.js";
const PENDING_AMOUNT = "…";
function totalUpdating(cart) {
  const taxes = cart.extensions?.["chic-taxes"];
  return taxes?.updating === true && !taxes.inclusive;
}
function taxRows(cart, withShipping) {
  const taxes = cart.extensions?.["chic-taxes"];
  if (!taxes?.enabled || taxes.inclusive) {
    return [];
  }
  const rows = taxes.lines.map((line) => ({ label: line.label, amount: withShipping ? line.amount : line.amount_without_shipping })).filter((line) => Number(line.amount) !== 0).map((line) => ({
    label: taxes.address_known ? line.label : sprintf(__("%s (estimated)"), line.label),
    value: taxes.updating ? PENDING_AMOUNT : formatMoney(line.amount, cart.totals)
  }));
  if (rows.length === 0 && !taxes.address_known) {
    return [{ label: taxes.label, value: __("Calculated at the next step") }];
  }
  return rows;
}
function includedTaxNote(cart, withShipping) {
  const taxes = cart.extensions?.["chic-taxes"];
  if (!taxes?.enabled || !taxes.inclusive) {
    return "";
  }
  const parts = taxes.lines.map((line) => ({ label: line.label, amount: withShipping ? line.amount : line.amount_without_shipping })).filter((line) => Number(line.amount) !== 0).map((line) => `${taxes.updating ? PENDING_AMOUNT : formatMoney(line.amount, cart.totals)} ${line.label}`);
  if (parts.length === 0) {
    return "";
  }
  return sprintf(taxes.address_known ? __("(includes %s)") : __("(includes %s, estimated)"), parts.join(", "));
}
function display(cart) {
  return cart.extensions?.["chic-taxes"]?.display ?? null;
}
function itemTotal(cart, item) {
  return display(cart)?.items[item.key]?.total ?? item.totals.line_total;
}
function itemSubtotal(cart, item) {
  return display(cart)?.items[item.key]?.subtotal ?? item.totals.line_subtotal ?? item.totals.line_total;
}
function subtotal(cart) {
  return display(cart)?.subtotal ?? cart.totals.total_items;
}
function shippingTotal(cart) {
  return display(cart)?.shipping ?? cart.totals.total_shipping;
}
function couponDiscount(cart, coupon) {
  return display(cart)?.coupons[coupon.code] ?? coupon.totals.total_discount;
}
function ratePrice(cart, rate) {
  return display(cart) ? String(Number(rate.price) + Number(rate.taxes ?? 0)) : rate.price;
}
function priceLabel(cart, tax) {
  return Number(tax ?? 0) > 0 ? cart.extensions?.["chic-taxes"]?.price_label ?? "" : "";
}
function feeRows(cart) {
  return (cart.fees ?? []).map((fee) => ({
    label: fee.name,
    value: formatMoney(display(cart)?.fees[fee.key] ?? fee.totals.total, cart.totals)
  }));
}
export {
  PENDING_AMOUNT,
  couponDiscount,
  feeRows,
  includedTaxNote,
  itemSubtotal,
  itemTotal,
  priceLabel,
  ratePrice,
  shippingTotal,
  subtotal,
  taxRows,
  totalUpdating
};
