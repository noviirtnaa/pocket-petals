import { createClient } from "https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2/+esm";

const SUPABASE_URL = "https://sbcragzxgosnlnthjtuc.supabase.co";
const SUPABASE_ANON_KEY = "sb_publishable_12Tyi3B4RSTIp-8kOBIpiQ_SRr9l0F5";


export const ADMIN_WA_NUMBER = "6282230880880";
export const supabase = createClient(SUPABASE_URL, SUPABASE_ANON_KEY);
