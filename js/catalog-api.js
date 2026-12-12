
import { getProducts } from "./product-api.js";

async function loadProducts() {
  try {
    const products = await getProducts();

    console.log("Data produk berhasil diambil:");
    console.table(products);

  } catch (error) {
    console.error("Tidak dapat memuat katalog:", error);
  }
}

loadProducts();
