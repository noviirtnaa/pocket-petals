CREATE TABLE IF NOT EXISTS public.products (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    category_id uuid NOT NULL REFERENCES public.categories (id),
    name text NOT NULL,
    flower_type text NOT NULL,
    description text,
    image_url text,
    mini_min numeric(12, 2) NOT NULL CHECK (mini_min >= 0),
    mini_max numeric(12, 2) NOT NULL CHECK (mini_max >= 0 AND mini_min <= mini_max),
    medium_min numeric(12, 2) NOT NULL CHECK (medium_min >= 0),
    medium_max numeric(12, 2) NOT NULL CHECK (medium_max >= 0 AND medium_min <= medium_max),
    jumbo_min numeric(12, 2) NOT NULL CHECK (jumbo_min >= 0),
    jumbo_max numeric(12, 2) NOT NULL CHECK (jumbo_max >= 0 AND jumbo_min <= jumbo_max),
    is_active boolean NOT NULL DEFAULT true,
    created_at timestamptz NOT NULL DEFAULT now()
);
