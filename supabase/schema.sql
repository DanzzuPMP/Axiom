-- ============================================================================
-- Axiom Live Server & Player Telemetry Schema for Supabase (PostgreSQL)
-- Run this once inside your Supabase Project -> SQL Editor -> New Query
-- ============================================================================

CREATE TABLE IF NOT EXISTS public.axiom_servers (
    server_id TEXT PRIMARY KEY,
    axiom_version TEXT NOT NULL DEFAULT '',
    os TEXT NOT NULL DEFAULT '',
    bedrock_players INTEGER NOT NULL DEFAULT 0 CHECK (bedrock_players >= 0 AND bedrock_players <= 10000),
    java_players INTEGER NOT NULL DEFAULT 0 CHECK (java_players >= 0 AND java_players <= 10000),
    total_players INTEGER NOT NULL DEFAULT 0 CHECK (total_players >= 0 AND total_players <= 10000),
    first_seen TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    last_seen TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_axiom_servers_last_seen
    ON public.axiom_servers (last_seen DESC);

ALTER TABLE public.axiom_servers ENABLE ROW LEVEL SECURITY;

-- Allow website/anon clients to read active anonymous server rows for Realtime
DROP POLICY IF EXISTS "Allow public read of active axiom servers" ON public.axiom_servers;
CREATE POLICY "Allow public read of active axiom servers"
    ON public.axiom_servers
    FOR SELECT
    TO anon, authenticated
    USING (last_seen > NOW() - INTERVAL '3 minutes');

-- Heartbeat RPC called asynchronously by Axiom servers every ~90 seconds
CREATE OR REPLACE FUNCTION public.upsert_axiom_heartbeat(
    p_server_id TEXT,
    p_version TEXT DEFAULT '',
    p_os TEXT DEFAULT '',
    p_bedrock INTEGER DEFAULT 0,
    p_java INTEGER DEFAULT 0
)
RETURNS VOID
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public
AS $$
DECLARE
    v_id TEXT := LEFT(TRIM(COALESCE(p_server_id, '')), 64);
    v_ver TEXT := LEFT(TRIM(COALESCE(p_version, '')), 32);
    v_os TEXT := LEFT(TRIM(COALESCE(p_os, '')), 24);
    v_bedrock INTEGER := GREATEST(0, LEAST(10000, COALESCE(p_bedrock, 0)));
    v_java INTEGER := GREATEST(0, LEAST(10000, COALESCE(p_java, 0)));
BEGIN
    IF LENGTH(v_id) < 8 THEN
        RETURN;
    END IF;

    INSERT INTO public.axiom_servers (
        server_id, axiom_version, os, bedrock_players, java_players, total_players, first_seen, last_seen
    ) VALUES (
        v_id, v_ver, v_os, v_bedrock, v_java, v_bedrock + v_java, NOW(), NOW()
    )
    ON CONFLICT (server_id) DO UPDATE SET
        axiom_version = EXCLUDED.axiom_version,
        os = EXCLUDED.os,
        bedrock_players = EXCLUDED.bedrock_players,
        java_players = EXCLUDED.java_players,
        total_players = EXCLUDED.total_players,
        last_seen = NOW();
END;
$$;

-- Aggregated realtime snapshot RPC consumed by https://axiommc.bond/ (window.AxiomStats)
CREATE OR REPLACE FUNCTION public.get_axiom_live_stats()
RETURNS JSONB
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = public
AS $$
    WITH active AS (
        SELECT *
        FROM public.axiom_servers
        WHERE last_seen > NOW() - INTERVAL '3 minutes'
    ),
    versions AS (
        SELECT axiom_version, COUNT(*) AS servers
        FROM active
        WHERE axiom_version <> ''
        GROUP BY axiom_version
        ORDER BY servers DESC
        LIMIT 10
    )
    SELECT jsonb_build_object(
        'active_servers', (SELECT COUNT(*)::INTEGER FROM active),
        'total_registered_servers', (SELECT COUNT(*)::INTEGER FROM public.axiom_servers),
        'online_players', COALESCE((SELECT SUM(total_players)::INTEGER FROM active), 0),
        'bedrock_players', COALESCE((SELECT SUM(bedrock_players)::INTEGER FROM active), 0),
        'java_players', COALESCE((SELECT SUM(java_players)::INTEGER FROM active), 0),
        'versions', COALESCE((SELECT jsonb_object_agg(axiom_version, servers) FROM versions), '{}'::jsonb),
        'updated_at', NOW()
    );
$$;

GRANT EXECUTE ON FUNCTION public.upsert_axiom_heartbeat(TEXT, TEXT, TEXT, INTEGER, INTEGER) TO anon, authenticated;
GRANT EXECUTE ON FUNCTION public.get_axiom_live_stats() TO anon, authenticated;

-- Enable Supabase Realtime events (optional live subscription in frontend)
DO $$
BEGIN
    ALTER PUBLICATION supabase_realtime ADD TABLE public.axiom_servers;
EXCEPTION
    WHEN duplicate_object THEN NULL;
END $$;
