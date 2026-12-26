import { supabase } from "./supabase.js";
import { requestAdminApi, restTablePath } from "./admin-api.js";

const productFields = [
  "mini_min",
  "mini_max",
  "medium_min",
  "medium_max",
  "jumbo_min",
  "jumbo_max",
];

function requireProductId(id) {
  if (typeof id !== "string" || id.trim() === "") {
    throw new Error("ID produk tidak valid.");
  }
}

function assertProductList(products) {
  if (
    !Array.isArray(products) ||
    products.some(
      (product) =>
        !product ||
        typeof product !== "object" ||
        Array.isArray(product) ||
        typeof product.id !== "string" ||
        typeof product.name !== "string" ||
        typeof product.category_id !== "string" ||
        typeof product.flower_type !== "string" ||
        productFields.some(
          (field) =>
            typeof product[field] !== "number" ||
            !Number.isFinite(product[field]),
        ),
    )
  ) {
    throw new Error(
      "Format data produk dari server tidak sesuai. Silakan coba lagi.",
    );
  }

  return products;
}

export async function getAdminProducts() {
  const products = await requestAdminApi(
    restTablePath("products", {
      select: "*, category:categories(name)",
      order: "created_at.desc",
    }),
    { parseJson: true },
  );

  return assertProductList(products);
}

export async function getAdminProduct(id) {
  requireProductId(id);
  const products = await requestAdminApi(
    restTablePath("products", {
      select: "*",
      id: `eq.${id}`,
      limit: "1",
    }),
    { parseJson: true },
  );
  const [product] = assertProductList(products);

  if (!product) {
    throw new Error("Produk tidak ditemukan atau tidak dapat diakses.");
  }

  return product;
}

export async function saveAdminProduct(id, product) {
  const isCreate = id === null || id === undefined;

  if (!isCreate) requireProductId(id);

  const path = isCreate
    ? "/rest/v1/products"
    : restTablePath("products", { id: `eq.${id}` });

  await requestAdminApi(path, {
    method: isCreate ? "POST" : "PATCH",
    body: product,
  });
}

export async function deleteAdminProduct(id) {
  requireProductId(id);
  await requestAdminApi(restTablePath("products", { id: `eq.${id}` }), {
    method: "DELETE",
  });
}

export async function uploadProductImage(file) {
  const extensions = {
    "image/jpeg": "jpg",
    "image/png": "png",
    "image/webp": "webp",
  };
  if (!file || typeof file.size !== "number" || typeof file.type !== "string") {
    throw new Error("File foto tidak valid.");
  }

  if (file.size > 5 * 1024 * 1024) {
    throw new Error("Ukuran foto maksimal 5 MB.");
  }

  const extension = extensions[file.type];

  if (!extension) {
    throw new Error("Format foto harus JPG, PNG, atau WEBP.");
  }

  const path = `${crypto.randomUUID()}.${extension}`;
  const encodedPath = path.split("/").map(encodeURIComponent).join("/");

  await requestAdminApi(
    `/storage/v1/object/product-images/${encodedPath}`,
    {
      method: "POST",
      body: file,
      headers: {
        "Content-Type": file.type,
        "Cache-Control": "max-age=3600",
        "x-upsert": "false",
      },
    },
  );

  return `${supabase.supabaseUrl}/storage/v1/object/public/product-images/${encodedPath}`;
}

export async function deleteProductImage(imageUrl) {
  if (!imageUrl) return;

  const image = new URL(imageUrl);
  const project = new URL(supabase.supabaseUrl);
  const marker = "/storage/v1/object/public/product-images/";

  if (image.origin !== project.origin || !image.pathname.includes(marker)) {
    return;
  }

  const encodedPath = image.pathname.slice(
    image.pathname.indexOf(marker) + marker.length,
  );
  const path = decodeURIComponent(encodedPath);

  if (!path) return;

  await requestAdminApi("/storage/v1/object/product-images", {
    method: "DELETE",
    body: { prefixes: [path] },
  });
}
