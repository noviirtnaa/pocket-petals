
import { supabase } from "./supabase.js";

// Mengambil data produk menggunakan Fetch API
export async function getProducts() {
  let response;

  try {
    response = await fetch(
      `${supabase.supabaseUrl}/rest/v1/products?select=*&is_active=eq.true&order=created_at.desc`,
      {
        method: "GET",
        headers: {
          apikey: supabase.supabaseKey,
          Authorization: `Bearer ${supabase.supabaseKey}`,
          "Content-Type": "application/json"
        }
      }
    );
  } catch (error) {
    console.error("Gagal terhubung ke API produk:", error);
    throw new Error(
      "Tidak dapat terhubung ke layanan katalog. Periksa koneksi internet lalu coba lagi."
    );
  }

  if (!response.ok) {
    throw new Error(
      `Layanan katalog sedang bermasalah (HTTP ${response.status}). Silakan coba lagi.`
    );
  }

  let data;

  try {
    data = await response.json();
  } catch (error) {
    console.error("Respons API produk bukan JSON yang valid:", error);
    throw new Error(
      "Server mengirim respons katalog yang tidak dapat dibaca. Silakan coba lagi nanti."
    );
  }

  if (
    !Array.isArray(data) ||
    data.some(
      (product) =>
        !product ||
        typeof product !== "object" ||
        Array.isArray(product) ||
        typeof product.id !== "string" ||
        typeof product.name !== "string"
    )
  ) {
    throw new Error(
      "Format data katalog dari server tidak sesuai. Silakan coba lagi nanti."
    );
  }

  return data;
}
