export { escapeHTML } from "./view-utils.js";

export function formatTransactionPrice(price) {
  return new Intl.NumberFormat("id-ID").format(price);
}
