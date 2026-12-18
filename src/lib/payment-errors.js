import { __ } from "./i18n.js";
function messages() {
  const declined = __("Your card was declined. Contact your bank or choose another payment method.");
  const number = __("The card number is incorrect.");
  const cvc = __("The security code (CVC) is incorrect.");
  const expiry = __("The card’s expiry date is incorrect.");
  const authenticate = __("Your bank could not confirm the payment. Try again or choose another payment method.");
  const tooMany = __("Too many attempts with this card. Try again later or choose another card.");
  return {
    processing_error: __("An error occurred while processing the card. Please try again."),
    card_declined: declined,
    generic_decline: declined,
    do_not_honor: declined,
    call_issuer: declined,
    fraudulent: declined,
    lost_card: declined,
    stolen_card: declined,
    pickup_card: declined,
    restricted_card: declined,
    security_violation: declined,
    transaction_not_allowed: declined,
    insufficient_funds: __("Your card was declined: insufficient funds. Choose another card or another payment method."),
    expired_card: __("Your card has expired. Choose another card."),
    card_not_supported: __("This card does not allow this type of purchase. Choose another card."),
    currency_not_supported: __("This card does not allow payments in this currency. Choose another card."),
    card_velocity_exceeded: tooMany,
    card_decline_rate_limit_exceeded: tooMany,
    incorrect_number: number,
    invalid_number: number,
    incomplete_number: __("The card number is incomplete."),
    incorrect_cvc: cvc,
    invalid_cvc: cvc,
    incomplete_cvc: __("The security code (CVC) is incomplete."),
    invalid_expiry_month: expiry,
    invalid_expiry_year: expiry,
    invalid_expiry_year_past: expiry,
    incomplete_expiry: __("The card’s expiry date is incomplete."),
    authentication_required: authenticate,
    payment_intent_authentication_failure: authenticate,
    setup_intent_authentication_failure: authenticate,
    payment_cancelled: __("The payment was cancelled.")
  };
}
function paypalErrorMessage(messages2, fallback) {
  if (typeof messages2 !== "string" || messages2.trim() === "") {
    return fallback;
  }
  const text = (new DOMParser().parseFromString(messages2, "text/html").body.textContent ?? "").replace(/\s+/g, " ").trim();
  if (/instrument presented was either declined|INSTRUMENT_DECLINED/i.test(text)) {
    return __("PayPal declined this payment method. Choose another one in the PayPal window or another payment method.");
  }
  if (/PAYER_ACTION_REQUIRED|payer has not yet approved|ORDER_NOT_APPROVED/i.test(text)) {
    return __("The PayPal payment was not approved. Please try again.");
  }
  return text || fallback;
}
function paymentErrorMessage(error, fallback) {
  if (!error) {
    return fallback;
  }
  const map = messages();
  return error.decline_code && map[error.decline_code] || error.code && map[error.code] || error.message || fallback;
}
export {
  paymentErrorMessage,
  paypalErrorMessage
};
