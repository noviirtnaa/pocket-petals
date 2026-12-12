import { supabase } from "./supabase.js";

const transactionsEndpoint = `${supabase.supabaseUrl}/rest/v1/transactions`;
const validStatuses = new Set([
  "menunggu_wa",
  "pending",
  "diproses",
  "selesai",
  "dibatalkan"
]);

function isTransactionRecord(transaction) {
  const validId =
    (typeof transaction.id === "string" && transaction.id.trim() !== "") ||
    (typeof transaction.id === "number" && Number.isSafeInteger(transaction.id));

  return (
    validId &&
    typeof transaction.order_code === "string" &&
    typeof transaction.product_name === "string" &&
    typeof transaction.product_size === "string" &&
    typeof transaction.customer_name === "string" &&
    typeof transaction.recipient_name === "string" &&
    typeof transaction.order_date === "string" &&
    typeof transaction.delivery_method === "string" &&
    typeof transaction.bouquet_color === "string" &&
    typeof transaction.flower_color === "string" &&
    typeof transaction.status === "string" &&
    typeof transaction.price === "number" &&
    Number.isFinite(transaction.price)
  );
}

async function getAccessToken() {
  const { data, error } = await supabase.auth.getSession();

  if (error) {
    console.error("Gagal memeriksa sesi transaksi:", error);
    throw new Error("Sesi login tidak dapat diverifikasi. Silakan masuk kembali.");
  }

  const accessToken = data.session?.access_token;
  if (!accessToken) {
    throw new Error("Sesi login tidak tersedia. Silakan masuk kembali.");
  }

  return accessToken;
}

async function requestTransactions(path, { method = "GET", payload, parseJson = false } = {}) {
  const accessToken = await getAccessToken();
  const headers = {
    apikey: supabase.supabaseKey,
    Authorization: `Bearer ${accessToken}`,
    Accept: "application/json"
  };

  const options = { method, headers };

  if (payload !== undefined) {
    headers["Content-Type"] = "application/json";
    headers.Prefer = "return=minimal";
    options.body = JSON.stringify(payload);
  }

  let response;

  try {
    response = await fetch(`${transactionsEndpoint}${path}`, options);
  } catch (error) {
    console.error("Gagal terhubung ke API transaksi:", error);
    throw new Error(
      "Tidak dapat terhubung ke layanan transaksi. Periksa koneksi internet lalu coba lagi."
    );
  }

  if (!response.ok) {
    if (response.status === 401 || response.status === 403) {
      throw new Error(
        "Sesi login tidak valid atau Anda tidak memiliki izin untuk transaksi ini."
      );
    }

    throw new Error(
      `Layanan transaksi sedang bermasalah (HTTP ${response.status}). Silakan coba lagi.`
    );
  }

  if (parseJson) {
    let data;

    try {
      data = await response.json();
    } catch (error) {
      console.error("Respons API transaksi bukan JSON yang valid:", error);
      throw new Error(
        "Server mengirim data transaksi yang tidak dapat dibaca. Silakan coba lagi."
      );
    }

    if (
      !Array.isArray(data) ||
      data.some(
        (transaction) =>
          !transaction ||
          typeof transaction !== "object" ||
          Array.isArray(transaction) ||
          !isTransactionRecord(transaction)
      )
    ) {
      throw new Error(
        "Format data transaksi dari server tidak sesuai. Silakan coba lagi."
      );
    }

    return data;
  }
}

export async function createTransaction(payload) {
  await requestTransactions("", { method: "POST", payload });
}

export async function getMyTransactions(userId) {
  const query = new URLSearchParams({
    select: "*",
    user_id: `eq.${userId}`,
    order: "created_at.desc"
  });

  return requestTransactions(`?${query}`, { parseJson: true });
}

export async function getAllTransactions() {
  const query = new URLSearchParams({
    select: "*",
    order: "created_at.desc"
  });

  return requestTransactions(`?${query}`, { parseJson: true });
}

export async function updateTransactionStatus(id, status) {
  if (typeof id !== "string" || id.trim() === "") {
    throw new Error("ID transaksi tidak valid.");
  }

  if (!validStatuses.has(status)) {
    throw new Error("Status transaksi tidak dikenal.");
  }

  const query = new URLSearchParams({ id: `eq.${id}` });

  await requestTransactions(`?${query}`, {
    method: "PATCH",
    payload: { status }
  });
}
