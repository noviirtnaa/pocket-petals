import { supabase } from "./supabase.js";

const restPrefix = "/rest/v1/";
const storagePrefix = "/storage/v1/object/";

export function restTablePath(table, parameters) {
  if (typeof table !== "string" || !/^[a-z_]+$/.test(table)) {
    throw new Error("Tabel API admin tidak valid.");
  }

  return `${restPrefix}${table}?${new URLSearchParams(parameters)}`;
}

export async function requestAdminApi(
  path,
  { method = "GET", body, parseJson = false, headers = {} } = {},
) {
  if (
    typeof path !== "string" ||
    (!path.startsWith(restPrefix) && !path.startsWith(storagePrefix))
  ) {
    throw new Error("Alamat API admin tidak valid.");
  }

  let sessionResult;

  try {
    sessionResult = await supabase.auth.getSession();
  } catch (error) {
    console.error("Gagal memeriksa sesi admin:", error);
    throw new Error("Sesi login tidak dapat diverifikasi. Silakan masuk kembali.");
  }

  if (sessionResult.error) {
    console.error("Gagal memeriksa sesi admin:", sessionResult.error);
    throw new Error("Sesi login tidak dapat diverifikasi. Silakan masuk kembali.");
  }

  const accessToken = sessionResult.data?.session?.access_token;
  if (!accessToken) {
    throw new Error("Sesi login tidak tersedia. Silakan masuk kembali.");
  }

  const requestHeaders = {
    apikey: supabase.supabaseKey,
    Authorization: `Bearer ${accessToken}`,
    Accept: "application/json",
    ...headers,
  };
  const options = { method, headers: requestHeaders };

  if (body !== undefined) {
    if (typeof Blob !== "undefined" && body instanceof Blob) {
      options.body = body;
    } else {
      requestHeaders["Content-Type"] = "application/json";
      requestHeaders.Prefer = "return=minimal";
      options.body = JSON.stringify(body);
    }
  }

  let response;

  try {
    response = await fetch(`${supabase.supabaseUrl}${path}`, options);
  } catch (error) {
    console.error("Gagal terhubung ke API admin:", error);
    throw new Error(
      "Tidak dapat terhubung ke layanan admin. Periksa koneksi internet lalu coba lagi.",
    );
  }

  if (!response.ok) {
    if (response.status === 401 || response.status === 403) {
      throw new Error(
        "Sesi login tidak valid atau Anda tidak memiliki izin admin.",
      );
    }

    throw new Error(
      `Layanan admin sedang bermasalah (HTTP ${response.status}). Silakan coba lagi.`,
    );
  }

  if (!parseJson) return null;

  try {
    return await response.json();
  } catch (error) {
    console.error("Respons API admin bukan JSON yang valid:", error);
    throw new Error(
      "Server mengirim data yang tidak dapat dibaca. Silakan coba lagi.",
    );
  }
}
