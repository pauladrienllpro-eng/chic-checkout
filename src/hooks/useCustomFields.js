import "react";
import "../lib/config.js";
import "../lib/optimistic-cart.js";
function methodKey(rate) {
  return `${rate.method_id}:${rate.instance_id}`;
}
export {
  methodKey
};
