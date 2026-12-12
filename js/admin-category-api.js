import { requestAdminApi, restTablePath } from "./admin-api.js";

function requireCategoryId(id) {
  if (typeof id !== "string" || id.trim() === "") {
    throw new Error("ID kategori tidak valid.");
  }
}

function assertCategoryList(categories) {
  if (
    !Array.isArray(categories) ||
    categories.some(
      (category) =>
        !category ||
        typeof category !== "object" ||
        Array.isArray(category) ||
        typeof category.id !== "string" ||
        typeof category.name !== "string" ||
        (category.description !== null &&
          category.description !== undefined &&
          typeof category.description !== "string"),
    )
  ) {
    throw new Error(
      "Format data kategori dari server tidak sesuai. Silakan coba lagi.",
    );
  }

  return categories;
}

export async function getAdminCategories() {
  const categories = await requestAdminApi(
    restTablePath("categories", {
      select: "id, name, description, created_at",
      order: "created_at.asc",
    }),
    { parseJson: true },
  );

  return assertCategoryList(categories);
}

export async function getAdminCategory(id) {
  requireCategoryId(id);
  const categories = await requestAdminApi(
    restTablePath("categories", {
      select: "id, name, description",
      id: `eq.${id}`,
      limit: "1",
    }),
    { parseJson: true },
  );
  const [category] = assertCategoryList(categories);

  if (!category) {
    throw new Error("Kategori tidak ditemukan atau tidak dapat diakses.");
  }

  return category;
}

export async function saveAdminCategory(id, category) {
  const isCreate = id === null || id === undefined;

  if (!isCreate) requireCategoryId(id);

  const path = isCreate
    ? "/rest/v1/categories"
    : restTablePath("categories", { id: `eq.${id}` });

  await requestAdminApi(path, {
    method: isCreate ? "POST" : "PATCH",
    body: category,
  });
}

export async function getCategoryProductCount(id) {
  requireCategoryId(id);
  const products = await requestAdminApi(
    restTablePath("products", {
      select: "id",
      category_id: `eq.${id}`,
    }),
    { parseJson: true },
  );

  if (
    !Array.isArray(products) ||
    products.some(
      (product) =>
        !product ||
        typeof product !== "object" ||
        Array.isArray(product) ||
        typeof product.id !== "string",
    )
  ) {
    throw new Error(
      "Format data produk terkait tidak sesuai. Silakan coba lagi.",
    );
  }

  return products.length;
}

export async function deleteAdminCategory(id) {
  requireCategoryId(id);
  await requestAdminApi(restTablePath("categories", { id: `eq.${id}` }), {
    method: "DELETE",
  });
}
