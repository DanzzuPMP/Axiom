-- Axiom Public Server Directory Schema (#servers on axiommc.bond)
-- Run once in Supabase Dashboard -> SQL Editor to enable live public server listing.

CREATE TABLE IF NOT EXISTS public.axiom_public_servers (
    server_id TEXT PRIMARY KEY,
    name TEXT NOT NULL,
    address TEXT NOT NULL,
    bedrock_port INTEGER NOT NULL DEFAULT 19132,
    java_port INTEGER NOT NULL DEFAULT 25565,
    axiom_version TEXT NOT NULL DEFAULT 'AV1.2.6',
    online_players INTEGER NOT NULL DEFAULT 0,
    max_players INTEGER NOT NULL DEFAULT 20,
    bedrock_players INTEGER NOT NULL DEFAULT 0,
    java_players INTEGER NOT NULL DEFAULT 0,
    description TEXT NOT NULL DEFAULT '',
    icon TEXT NOT NULL DEFAULT '',
    last_seen TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    first_seen TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

ALTER TABLE public.axiom_public_servers ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "Public read active axiom_public_servers" ON public.axiom_public_servers;
CREATE POLICY "Public read active axiom_public_servers"
    ON public.axiom_public_servers
    FOR SELECT
    USING (last_seen > NOW() - INTERVAL '5 minutes');

CREATE OR REPLACE FUNCTION public.upsert_axiom_public_server(
    p_server_id TEXT,
    p_name TEXT,
    p_address TEXT,
    p_bedrock_port INTEGER DEFAULT 19132,
    p_java_port INTEGER DEFAULT 25565,
    p_version TEXT DEFAULT 'AV1.2.6',
    p_online_players INTEGER DEFAULT 0,
    p_max_players INTEGER DEFAULT 20,
    p_bedrock_players INTEGER DEFAULT 0,
    p_java_players INTEGER DEFAULT 0,
    p_description TEXT DEFAULT '',
    p_icon TEXT DEFAULT ''
)
RETURNS VOID
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public
AS $$
BEGIN
    IF COALESCE(TRIM(p_server_id), '') = '' OR COALESCE(TRIM(p_address), '') = '' THEN
        RETURN;
    END IF;

    INSERT INTO public.axiom_public_servers (
        server_id, name, address, bedrock_port, java_port, axiom_version,
        online_players, max_players, bedrock_players, java_players,
        description, icon, last_seen, first_seen
    ) VALUES (
        LEFT(TRIM(p_server_id), 64),
        LEFT(COALESCE(NULLIF(TRIM(p_name), ''), 'Axiom Server'), 80),
        LEFT(TRIM(p_address), 128),
        GREATEST(1, LEAST(65535, COALESCE(p_bedrock_port, 19132))),
        GREATEST(0, LEAST(65535, COALESCE(p_java_port, 25565))),
        LEFT(COALESCE(NULLIF(TRIM(p_version), ''), 'AV1.2.6'), 32),
        GREATEST(0, COALESCE(p_online_players, 0)),
        GREATEST(1, COALESCE(p_max_players, 20)),
        GREATEST(0, COALESCE(p_bedrock_players, 0)),
        GREATEST(0, COALESCE(p_java_players, 0)),
        LEFT(COALESCE(TRIM(p_description), ''), 180),
        CASE WHEN p_icon LIKE 'data:image/png;base64,%' AND LENGTH(p_icon) <= 32768 THEN p_icon ELSE '' END,
        NOW(),
        NOW()
    )
    ON CONFLICT (server_id) DO UPDATE SET
        name = EXCLUDED.name,
        address = EXCLUDED.address,
        bedrock_port = EXCLUDED.bedrock_port,
        java_port = EXCLUDED.java_port,
        axiom_version = EXCLUDED.axiom_version,
        online_players = EXCLUDED.online_players,
        max_players = EXCLUDED.max_players,
        bedrock_players = EXCLUDED.bedrock_players,
        java_players = EXCLUDED.java_players,
        description = EXCLUDED.description,
        icon = EXCLUDED.icon,
        last_seen = NOW();
END;
$$;

REVOKE ALL ON FUNCTION public.upsert_axiom_public_server(TEXT, TEXT, TEXT, INTEGER, INTEGER, TEXT, INTEGER, INTEGER, INTEGER, INTEGER, TEXT, TEXT) FROM PUBLIC;
GRANT EXECUTE ON FUNCTION public.upsert_axiom_public_server(TEXT, TEXT, TEXT, INTEGER, INTEGER, TEXT, INTEGER, INTEGER, INTEGER, INTEGER, TEXT, TEXT) TO anon, authenticated;

DO $$
BEGIN
    ALTER PUBLICATION supabase_realtime ADD TABLE public.axiom_public_servers;
EXCEPTION
    WHEN duplicate_object THEN NULL;
END $$;
