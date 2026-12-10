import "react/jsx-runtime";
import { useState, useEffect } from "react";
import "../../lib/config.js";
import "../../lib/optimistic-cart.js";
import "react-dom";
const MOBILE_QUERY = "(max-width: 560px)";
function useIsMobile() {
  const [mobile, setMobile] = useState(() => typeof window !== "undefined" && window.matchMedia(MOBILE_QUERY).matches);
  useEffect(() => {
    const query = window.matchMedia(MOBILE_QUERY);
    const update = () => setMobile(query.matches);
    query.addEventListener("change", update);
    return () => query.removeEventListener("change", update);
  }, []);
  return mobile;
}
export {
  useIsMobile
};
