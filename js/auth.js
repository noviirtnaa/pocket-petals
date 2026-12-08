
import { supabase } from "./supabase.js";

export async function getCurrentUser() {
  const {
    data: { session },
  } = await supabase.auth.getSession();

  if (!session) return null;

  const { data: profile } = await supabase
    .from("profiles")
    .select("*")
    .eq("id", session.user.id)
    .single();

  return { user: session.user, profile };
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

  if (!auth || auth.profile?.role !== "admin") {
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

  if (auth.profile?.role === "admin") {
    window.location.href = "admin/dashboard.html";
  } else {
    window.location.href = "index.html";
  }
}

export async function logout() {
  await supabase.auth.signOut();

  const prefix = window.location.pathname.includes("/admin/") ? "../" : "";

  window.location.href = `${prefix}index.html`;
}
