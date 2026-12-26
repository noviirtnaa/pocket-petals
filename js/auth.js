
import { supabase } from "./supabase.js";

export async function getCurrentUser() {
  try {
    const {
      data: { session },
      error: sessionError,
    } = await supabase.auth.getSession();

    if (sessionError || !session) {
      return null;
    }

    const { data: profile, error: profileError } = await supabase
      .from("profiles")
      .select("id, full_name, role")
      .eq("id", session.user.id)
      .single();

    if (profileError || !profile) {
      console.error("Gagal mengambil profil pengguna:", profileError);
      return null;
    }

    if (!["admin", "customer"].includes(profile.role)) {
      console.error("Role pengguna tidak valid.");
      return null;
    }

    return {
      user: session.user,
      profile,
    };
  } catch (error) {
    console.error("Terjadi kesalahan saat memeriksa pengguna:", error);
    return null;
  }
}

export async function requireAuth(redirectBackUrl = "index.html") {
  const auth = await getCurrentUser();

  if (!auth) {
    const prefix = window.location.pathname.includes("/admin/") ? "../" : "";

    window.location.href = `${prefix}login.html?redirect=${encodeURIComponent(redirectBackUrl)}`;
    return null;
  }

  return auth;
}

export async function requireAdmin() {
  const auth = await getCurrentUser();

  if (!auth || auth.profile.role !== "admin") {
    alert("Akses ditolak! Halaman ini khusus Admin.");

    const prefix = window.location.pathname.includes("/admin/") ? "../" : "";

    window.location.href = `${prefix}login.html`;
    return null;
  }

  return auth;
}

export async function redirectLoggedInUser() {
  const auth = await getCurrentUser();

  if (!auth) return;

  if (auth.profile.role === "admin") {
    window.location.href = "admin/dashboard.html";
  } else if (auth.profile.role === "customer") {
    window.location.href = "index.html";
  }
}

export async function logout() {
  const { error } = await supabase.auth.signOut();

  if (error) {
    console.error("Gagal logout:", error);
    alert("Gagal keluar dari akun. Silakan coba lagi.");
    return;
  }

  const prefix = window.location.pathname.includes("/admin/") ? "../" : "";

  window.location.href = `${prefix}index.html`;
}
