BEGIN;

ALTER TABLE public.profiles
    ADD COLUMN IF NOT EXISTS full_name text;

CREATE OR REPLACE FUNCTION public.handle_new_user()
RETURNS trigger
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = ''
AS $function$
BEGIN
    INSERT INTO public.profiles (id, full_name, role)
    VALUES (
        new.id,
        COALESCE(new.raw_user_meta_data->>'full_name', 'Pelanggan'),
        'customer'
    );
    RETURN new;
END;
$function$;

CREATE OR REPLACE FUNCTION public.is_admin()
RETURNS boolean
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = ''
AS $function$
    SELECT EXISTS (
        SELECT 1
        FROM public.profiles AS profile
        WHERE profile.id = auth.uid()
          AND profile.role = 'admin'
    );
$function$;

REVOKE ALL ON FUNCTION public.is_admin() FROM PUBLIC;
REVOKE ALL ON FUNCTION public.is_admin() FROM anon, service_role;
GRANT EXECUTE ON FUNCTION public.is_admin() TO authenticated;

CREATE OR REPLACE FUNCTION public.pocket_petals_is_admin()
RETURNS boolean
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = ''
AS $function$
    SELECT public.is_admin();
$function$;

REVOKE ALL ON FUNCTION public.pocket_petals_is_admin() FROM PUBLIC;
REVOKE ALL ON FUNCTION public.pocket_petals_is_admin() FROM anon, service_role;
GRANT EXECUTE ON FUNCTION public.pocket_petals_is_admin() TO authenticated;

ALTER TABLE public.profiles ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.categories ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.products ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.transactions ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS stage5_profiles_select_self ON public.profiles;
DROP POLICY IF EXISTS stage5_profiles_select_boundary ON public.profiles;
DROP POLICY IF EXISTS stage5_profiles_anon_denied ON public.profiles;
DROP POLICY IF EXISTS stage5_profiles_insert_denied ON public.profiles;
DROP POLICY IF EXISTS stage5_profiles_update_denied ON public.profiles;
DROP POLICY IF EXISTS stage5_profiles_delete_denied ON public.profiles;

CREATE POLICY stage5_profiles_select_self
    ON public.profiles FOR SELECT TO authenticated
    USING (id = (SELECT auth.uid()));
CREATE POLICY stage5_profiles_select_boundary
    ON public.profiles AS RESTRICTIVE FOR SELECT TO authenticated
    USING (id = (SELECT auth.uid()));
CREATE POLICY stage5_profiles_anon_denied
    ON public.profiles AS RESTRICTIVE FOR ALL TO anon
    USING (false)
    WITH CHECK (false);
CREATE POLICY stage5_profiles_insert_denied
    ON public.profiles AS RESTRICTIVE FOR INSERT TO authenticated
    WITH CHECK (false);
CREATE POLICY stage5_profiles_update_denied
    ON public.profiles AS RESTRICTIVE FOR UPDATE TO authenticated
    USING (false)
    WITH CHECK (false);
CREATE POLICY stage5_profiles_delete_denied
    ON public.profiles AS RESTRICTIVE FOR DELETE TO authenticated
    USING (false);

DROP POLICY IF EXISTS stage5_categories_public_read ON public.categories;
DROP POLICY IF EXISTS stage5_categories_admin_write ON public.categories;
DROP POLICY IF EXISTS stage5_categories_public_read_boundary ON public.categories;
DROP POLICY IF EXISTS stage5_categories_insert_admin_boundary ON public.categories;
DROP POLICY IF EXISTS stage5_categories_update_admin_boundary ON public.categories;
DROP POLICY IF EXISTS stage5_categories_delete_admin_boundary ON public.categories;

CREATE POLICY stage5_categories_public_read
    ON public.categories FOR SELECT TO anon, authenticated
    USING (true);
CREATE POLICY stage5_categories_admin_write
    ON public.categories FOR ALL TO authenticated
    USING ((SELECT public.pocket_petals_is_admin()))
    WITH CHECK ((SELECT public.pocket_petals_is_admin()));
CREATE POLICY stage5_categories_public_read_boundary
    ON public.categories AS RESTRICTIVE FOR SELECT TO anon, authenticated
    USING (true);
CREATE POLICY stage5_categories_insert_admin_boundary
    ON public.categories AS RESTRICTIVE FOR INSERT TO authenticated
    WITH CHECK ((SELECT public.pocket_petals_is_admin()));
CREATE POLICY stage5_categories_update_admin_boundary
    ON public.categories AS RESTRICTIVE FOR UPDATE TO authenticated
    USING ((SELECT public.pocket_petals_is_admin()))
    WITH CHECK ((SELECT public.pocket_petals_is_admin()));
CREATE POLICY stage5_categories_delete_admin_boundary
    ON public.categories AS RESTRICTIVE FOR DELETE TO authenticated
    USING ((SELECT public.pocket_petals_is_admin()));

DROP POLICY IF EXISTS stage5_products_public_read ON public.products;
DROP POLICY IF EXISTS stage5_products_authenticated_read ON public.products;
DROP POLICY IF EXISTS stage5_products_admin_write ON public.products;
DROP POLICY IF EXISTS stage5_products_public_read_boundary ON public.products;
DROP POLICY IF EXISTS stage5_products_authenticated_read_boundary ON public.products;
DROP POLICY IF EXISTS stage5_products_insert_admin_boundary ON public.products;
DROP POLICY IF EXISTS stage5_products_update_admin_boundary ON public.products;
DROP POLICY IF EXISTS stage5_products_delete_admin_boundary ON public.products;

CREATE POLICY stage5_products_public_read
    ON public.products FOR SELECT TO anon
    USING (is_active);
CREATE POLICY stage5_products_authenticated_read
    ON public.products FOR SELECT TO authenticated
    USING (is_active OR (SELECT public.pocket_petals_is_admin()));
CREATE POLICY stage5_products_admin_write
    ON public.products FOR ALL TO authenticated
    USING ((SELECT public.pocket_petals_is_admin()))
    WITH CHECK ((SELECT public.pocket_petals_is_admin()));
CREATE POLICY stage5_products_public_read_boundary
    ON public.products AS RESTRICTIVE FOR SELECT TO anon
    USING (is_active);
CREATE POLICY stage5_products_authenticated_read_boundary
    ON public.products AS RESTRICTIVE FOR SELECT TO authenticated
    USING (is_active OR (SELECT public.pocket_petals_is_admin()));
CREATE POLICY stage5_products_insert_admin_boundary
    ON public.products AS RESTRICTIVE FOR INSERT TO authenticated
    WITH CHECK ((SELECT public.pocket_petals_is_admin()));
CREATE POLICY stage5_products_update_admin_boundary
    ON public.products AS RESTRICTIVE FOR UPDATE TO authenticated
    USING ((SELECT public.pocket_petals_is_admin()))
    WITH CHECK ((SELECT public.pocket_petals_is_admin()));
CREATE POLICY stage5_products_delete_admin_boundary
    ON public.products AS RESTRICTIVE FOR DELETE TO authenticated
    USING ((SELECT public.pocket_petals_is_admin()));

DROP POLICY IF EXISTS stage5_transactions_select_owner_or_admin ON public.transactions;
DROP POLICY IF EXISTS stage5_transactions_insert_owner_or_admin ON public.transactions;
DROP POLICY IF EXISTS stage5_transactions_update_admin ON public.transactions;
DROP POLICY IF EXISTS stage5_transactions_delete_admin ON public.transactions;
DROP POLICY IF EXISTS stage5_transactions_select_boundary ON public.transactions;
DROP POLICY IF EXISTS stage5_transactions_insert_boundary ON public.transactions;
DROP POLICY IF EXISTS stage5_transactions_update_boundary ON public.transactions;
DROP POLICY IF EXISTS stage5_transactions_delete_boundary ON public.transactions;
DROP POLICY IF EXISTS stage5_transactions_anon_denied ON public.transactions;

CREATE POLICY stage5_transactions_select_owner_or_admin
    ON public.transactions FOR SELECT TO authenticated
    USING (user_id = (SELECT auth.uid()) OR (SELECT public.pocket_petals_is_admin()));
CREATE POLICY stage5_transactions_insert_owner_or_admin
    ON public.transactions FOR INSERT TO authenticated
    WITH CHECK (user_id = (SELECT auth.uid()) OR (SELECT public.pocket_petals_is_admin()));
CREATE POLICY stage5_transactions_update_admin
    ON public.transactions FOR UPDATE TO authenticated
    USING ((SELECT public.pocket_petals_is_admin()))
    WITH CHECK ((SELECT public.pocket_petals_is_admin()));
CREATE POLICY stage5_transactions_delete_admin
    ON public.transactions FOR DELETE TO authenticated
    USING ((SELECT public.pocket_petals_is_admin()));
CREATE POLICY stage5_transactions_select_boundary
    ON public.transactions AS RESTRICTIVE FOR SELECT TO authenticated
    USING (user_id = (SELECT auth.uid()) OR (SELECT public.pocket_petals_is_admin()));
CREATE POLICY stage5_transactions_insert_boundary
    ON public.transactions AS RESTRICTIVE FOR INSERT TO authenticated
    WITH CHECK (user_id = (SELECT auth.uid()) OR (SELECT public.pocket_petals_is_admin()));
CREATE POLICY stage5_transactions_update_boundary
    ON public.transactions AS RESTRICTIVE FOR UPDATE TO authenticated
    USING ((SELECT public.pocket_petals_is_admin()))
    WITH CHECK ((SELECT public.pocket_petals_is_admin()));
CREATE POLICY stage5_transactions_delete_boundary
    ON public.transactions AS RESTRICTIVE FOR DELETE TO authenticated
    USING ((SELECT public.pocket_petals_is_admin()));
CREATE POLICY stage5_transactions_anon_denied
    ON public.transactions AS RESTRICTIVE FOR ALL TO anon
    USING (false)
    WITH CHECK (false);

DO $block$
DECLARE
    bucket_is_public boolean;
BEGIN
    SELECT bucket.public
    INTO bucket_is_public
    FROM storage.buckets AS bucket
    WHERE bucket.id = 'product-images';

    IF bucket_is_public IS NULL THEN
        RAISE EXCEPTION 'Create the product-images Storage bucket before applying migration 005.';
    END IF;

    IF NOT bucket_is_public THEN
        RAISE EXCEPTION 'Inspect existing product-images objects and make the bucket public manually before applying migration 005.';
    END IF;
END;
$block$;

UPDATE storage.buckets
SET file_size_limit = 5242880,
    allowed_mime_types = ARRAY['image/jpeg', 'image/png', 'image/webp']
WHERE id = 'product-images';

ALTER TABLE storage.objects ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS stage5_product_images_admin_insert ON storage.objects;
DROP POLICY IF EXISTS stage5_product_images_admin_update ON storage.objects;
DROP POLICY IF EXISTS stage5_product_images_admin_delete ON storage.objects;
DROP POLICY IF EXISTS stage5_product_images_insert_boundary ON storage.objects;
DROP POLICY IF EXISTS stage5_product_images_update_boundary ON storage.objects;
DROP POLICY IF EXISTS stage5_product_images_delete_boundary ON storage.objects;
DROP POLICY IF EXISTS stage5_product_images_anon_insert_denied ON storage.objects;
DROP POLICY IF EXISTS stage5_product_images_anon_update_denied ON storage.objects;
DROP POLICY IF EXISTS stage5_product_images_anon_delete_denied ON storage.objects;

CREATE POLICY stage5_product_images_admin_insert
    ON storage.objects FOR INSERT TO authenticated
    WITH CHECK (
        bucket_id = 'product-images'
        AND (SELECT public.pocket_petals_is_admin())
    );
CREATE POLICY stage5_product_images_admin_update
    ON storage.objects FOR UPDATE TO authenticated
    USING (
        bucket_id = 'product-images'
        AND (SELECT public.pocket_petals_is_admin())
    )
    WITH CHECK (
        bucket_id = 'product-images'
        AND (SELECT public.pocket_petals_is_admin())
    );
CREATE POLICY stage5_product_images_admin_delete
    ON storage.objects FOR DELETE TO authenticated
    USING (
        bucket_id = 'product-images'
        AND (SELECT public.pocket_petals_is_admin())
    );
CREATE POLICY stage5_product_images_insert_boundary
    ON storage.objects AS RESTRICTIVE FOR INSERT TO authenticated
    WITH CHECK (
        bucket_id <> 'product-images'
        OR (SELECT public.pocket_petals_is_admin())
    );
CREATE POLICY stage5_product_images_update_boundary
    ON storage.objects AS RESTRICTIVE FOR UPDATE TO authenticated
    USING (
        bucket_id <> 'product-images'
        OR (SELECT public.pocket_petals_is_admin())
    )
    WITH CHECK (
        bucket_id <> 'product-images'
        OR (SELECT public.pocket_petals_is_admin())
    );
CREATE POLICY stage5_product_images_delete_boundary
    ON storage.objects AS RESTRICTIVE FOR DELETE TO authenticated
    USING (
        bucket_id <> 'product-images'
        OR (SELECT public.pocket_petals_is_admin())
    );
CREATE POLICY stage5_product_images_anon_insert_denied
    ON storage.objects AS RESTRICTIVE FOR INSERT TO anon
    WITH CHECK (bucket_id <> 'product-images');
CREATE POLICY stage5_product_images_anon_update_denied
    ON storage.objects AS RESTRICTIVE FOR UPDATE TO anon
    USING (bucket_id <> 'product-images')
    WITH CHECK (bucket_id <> 'product-images');
CREATE POLICY stage5_product_images_anon_delete_denied
    ON storage.objects AS RESTRICTIVE FOR DELETE TO anon
    USING (bucket_id <> 'product-images');

COMMIT;