-- MIKKE データベーススキーマ 初稿 (v1 draft)
-- 出典: Notion「04｜データベース設計」(テーブル案v1・実装前レビュー必須)
--
-- 注意:
--   * 設計ページ上は「確定スキーマではない」。本ファイルは候補案をSQL化した下書きで、
--     未決の設計課題には設計ページに書かれた候補のうち保守的な案を仮置きしている。
--     仮置き箇所は「-- DECISION:」で示す。Notionで確定したら修正すること。
--   * db/init には置かない（初回起動時の自動実行を避けるため）。確認後に手動で適用する。
--   * 時刻は timestamptz（UTC保存、表示時に変換）。主キーは BIGINT IDENTITY。
--   * Laravel導入後は、このSQLを元にマイグレーションへ移し替える想定。
--
-- 適用例:
--   psql -h localhost -p 5433 -U mikke -d mikke -f db/schema/001_draft_schema.sql

BEGIN;

CREATE EXTENSION IF NOT EXISTS postgis;

-- ============================================================
-- アカウント・組織
-- ============================================================

CREATE TABLE users (
    id            BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    email         VARCHAR(255) NOT NULL UNIQUE,
    name          VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    is_active     BOOLEAN      NOT NULL DEFAULT TRUE,
    created_at    TIMESTAMPTZ  NOT NULL DEFAULT now(),
    updated_at    TIMESTAMPTZ  NOT NULL DEFAULT now()
);

CREATE TABLE organizations (
    id         BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name       VARCHAR(255) NOT NULL,
    created_at TIMESTAMPTZ  NOT NULL DEFAULT now(),
    updated_at TIMESTAMPTZ  NOT NULL DEFAULT now()
);

CREATE TABLE organization_members (
    id              BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    organization_id BIGINT      NOT NULL REFERENCES organizations (id) ON DELETE CASCADE,
    user_id         BIGINT      NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    -- DECISION: ロール体系は未決のため、値の制約は付けずに文字列で保持する。
    role            VARCHAR(50) NOT NULL,
    created_at      TIMESTAMPTZ NOT NULL DEFAULT now(),
    UNIQUE (organization_id, user_id)
);
CREATE INDEX idx_organization_members_user ON organization_members (user_id);

-- ============================================================
-- 地域・場所
-- ============================================================

CREATE TABLE regions (
    id         BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    parent_id  BIGINT       REFERENCES regions (id) ON DELETE RESTRICT,
    name       VARCHAR(255) NOT NULL,
    -- DECISION: 同名地域を許容するため、slugは親地域内で一意にする（ルート同士も一意）。
    slug       VARCHAR(255) NOT NULL,
    created_at TIMESTAMPTZ  NOT NULL DEFAULT now(),
    updated_at TIMESTAMPTZ  NOT NULL DEFAULT now(),
    CONSTRAINT regions_parent_slug_unique UNIQUE NULLS NOT DISTINCT (parent_id, slug),
    CONSTRAINT regions_not_self_parent CHECK (parent_id IS NULL OR parent_id <> id)
);
CREATE INDEX idx_regions_parent ON regions (parent_id);

CREATE TABLE place_types (
    id         BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    slug       VARCHAR(100) NOT NULL UNIQUE,
    name       VARCHAR(255) NOT NULL,
    created_at TIMESTAMPTZ  NOT NULL DEFAULT now()
);

CREATE TABLE places (
    id                         BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    region_id                  BIGINT       NOT NULL REFERENCES regions (id) ON DELETE RESTRICT,
    -- DECISION: 場所の管理主体を必須にしない。作成組織・管理組織・実際の施設運営者を区別する。
    created_by_organization_id BIGINT       NOT NULL REFERENCES organizations (id) ON DELETE RESTRICT,
    managing_organization_id   BIGINT       REFERENCES organizations (id) ON DELETE SET NULL,
    operator_name              VARCHAR(255),
    name                       VARCHAR(255) NOT NULL,
    description                TEXT,
    address                    VARCHAR(500),
    location                   geography(Point, 4326) NOT NULL,
    status                     VARCHAR(20)  NOT NULL DEFAULT 'draft'
                               CHECK (status IN ('draft', 'published', 'archived')),
    created_at                 TIMESTAMPTZ  NOT NULL DEFAULT now(),
    updated_at                 TIMESTAMPTZ  NOT NULL DEFAULT now()
);
CREATE INDEX idx_places_location ON places USING GIST (location);
CREATE INDEX idx_places_region   ON places (region_id);
CREATE INDEX idx_places_status   ON places (status);
CREATE INDEX idx_places_created_by_org ON places (created_by_organization_id);
CREATE INDEX idx_places_managing_org   ON places (managing_organization_id);

CREATE TABLE place_type_assignments (
    place_id      BIGINT NOT NULL REFERENCES places (id) ON DELETE CASCADE,
    place_type_id BIGINT NOT NULL REFERENCES place_types (id) ON DELETE CASCADE,
    PRIMARY KEY (place_id, place_type_id)
);
CREATE INDEX idx_place_type_assignments_type ON place_type_assignments (place_type_id);

-- ============================================================
-- コンテンツ
-- ============================================================

CREATE TABLE categories (
    id         BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    slug       VARCHAR(100) NOT NULL UNIQUE,
    name       VARCHAR(255) NOT NULL,
    sort_order INTEGER      NOT NULL DEFAULT 0,
    created_at TIMESTAMPTZ  NOT NULL DEFAULT now()
);

CREATE TABLE contents (
    id                    BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    owner_organization_id BIGINT       NOT NULL REFERENCES organizations (id) ON DELETE RESTRICT,
    created_by_user_id    BIGINT       REFERENCES users (id) ON DELETE SET NULL,
    title                 VARCHAR(255) NOT NULL,
    summary               TEXT,
    status                VARCHAR(20)  NOT NULL DEFAULT 'draft'
                          CHECK (status IN ('draft', 'published', 'archived')),
    available_from        TIMESTAMPTZ,
    available_until       TIMESTAMPTZ,
    -- DECISION: 初回公開日時と最新公開日時を区別して持つ。
    first_published_at    TIMESTAMPTZ,
    last_published_at     TIMESTAMPTZ,
    created_at            TIMESTAMPTZ  NOT NULL DEFAULT now(),
    updated_at            TIMESTAMPTZ  NOT NULL DEFAULT now(),
    CONSTRAINT contents_available_range CHECK (
        available_from IS NULL OR available_until IS NULL OR available_until > available_from
    )
);
CREATE INDEX idx_contents_owner_org ON contents (owner_organization_id);
CREATE INDEX idx_contents_status_published ON contents (status, last_published_at);

CREATE TABLE content_places (
    content_id BIGINT NOT NULL REFERENCES contents (id) ON DELETE CASCADE,
    place_id   BIGINT NOT NULL REFERENCES places (id) ON DELETE CASCADE,
    PRIMARY KEY (content_id, place_id)
);
CREATE INDEX idx_content_places_place ON content_places (place_id);

CREATE TABLE content_regions (
    content_id BIGINT NOT NULL REFERENCES contents (id) ON DELETE CASCADE,
    region_id  BIGINT NOT NULL REFERENCES regions (id) ON DELETE CASCADE,
    PRIMARY KEY (content_id, region_id)
);
CREATE INDEX idx_content_regions_region ON content_regions (region_id);

CREATE TABLE content_categories (
    content_id  BIGINT NOT NULL REFERENCES contents (id) ON DELETE CASCADE,
    category_id BIGINT NOT NULL REFERENCES categories (id) ON DELETE CASCADE,
    PRIMARY KEY (content_id, category_id)
);
CREATE INDEX idx_content_categories_category ON content_categories (category_id);

-- ---- メディア ----

CREATE TABLE media (
    id                 BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    organization_id    BIGINT       NOT NULL REFERENCES organizations (id) ON DELETE RESTRICT,
    uploaded_by_user_id BIGINT      REFERENCES users (id) ON DELETE SET NULL,
    storage_disk       VARCHAR(50)  NOT NULL,
    storage_path       VARCHAR(500) NOT NULL,
    mime_type          VARCHAR(100) NOT NULL,
    size_bytes         BIGINT       NOT NULL CHECK (size_bytes >= 0),
    width              INTEGER      CHECK (width IS NULL OR width > 0),
    height             INTEGER      CHECK (height IS NULL OR height > 0),
    alt_text           VARCHAR(500),
    -- DECISION: ライセンス・帰属表示は専用カラムで保持する（条件の詳細ルールは未決）。
    license_name       VARCHAR(255),
    license_url        VARCHAR(1000),
    attribution_text   VARCHAR(500),
    source_url         VARCHAR(1000),
    created_at         TIMESTAMPTZ  NOT NULL DEFAULT now(),
    UNIQUE (storage_disk, storage_path)
);
CREATE INDEX idx_media_org ON media (organization_id);

CREATE TABLE content_media (
    content_id BIGINT      NOT NULL REFERENCES contents (id) ON DELETE CASCADE,
    media_id   BIGINT      NOT NULL REFERENCES media (id) ON DELETE RESTRICT,
    role       VARCHAR(20) NOT NULL CHECK (role IN ('cover', 'gallery')),
    sort_order INTEGER     NOT NULL DEFAULT 0,
    PRIMARY KEY (content_id, media_id)
);
-- カバー画像は1コンテンツにつき1枚まで
CREATE UNIQUE INDEX uq_content_media_one_cover
    ON content_media (content_id) WHERE role = 'cover';
CREATE INDEX idx_content_media_media ON content_media (media_id);

-- ---- 本文ブロック ----
-- DECISION: image型とsection_mediaの二重表現を避けるため、section_mediaテーブルは作らず
--           content_sections に block_type と media_id を持たせる。
--           （設計ページ候補の section_media を省略した結果、テーブル数は24）

CREATE TABLE content_sections (
    id         BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    content_id BIGINT      NOT NULL REFERENCES contents (id) ON DELETE CASCADE,
    block_type VARCHAR(20) NOT NULL CHECK (block_type IN ('text', 'image', 'quote')),
    body       TEXT,
    media_id   BIGINT      REFERENCES media (id) ON DELETE RESTRICT,
    sort_order INTEGER     NOT NULL DEFAULT 0,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT content_sections_block_shape CHECK (
        (block_type = 'image' AND media_id IS NOT NULL)
        OR (block_type IN ('text', 'quote') AND body IS NOT NULL AND media_id IS NULL)
    )
);
CREATE INDEX idx_content_sections_content ON content_sections (content_id, sort_order);
CREATE INDEX idx_content_sections_media   ON content_sections (media_id);

-- ---- 出典 ----

CREATE TABLE content_sources (
    id              BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    organization_id BIGINT       NOT NULL REFERENCES organizations (id) ON DELETE RESTRICT,
    -- DECISION: URLのない出典（書籍・インタビュー等）も扱えるよう、種別と引用文を持つ。
    source_type     VARCHAR(20)  NOT NULL CHECK (source_type IN ('url', 'book', 'interview', 'other')),
    title           VARCHAR(500) NOT NULL,
    url             VARCHAR(1000),
    citation        TEXT,
    created_at      TIMESTAMPTZ  NOT NULL DEFAULT now(),
    CONSTRAINT content_sources_url_required CHECK (source_type <> 'url' OR url IS NOT NULL)
);
CREATE INDEX idx_content_sources_org ON content_sources (organization_id);

CREATE TABLE content_source_links (
    content_id        BIGINT NOT NULL REFERENCES contents (id) ON DELETE CASCADE,
    content_source_id BIGINT NOT NULL REFERENCES content_sources (id) ON DELETE RESTRICT,
    PRIMARY KEY (content_id, content_source_id)
);
CREATE INDEX idx_content_source_links_source ON content_source_links (content_source_id);

-- ============================================================
-- 旅行者・推薦・分析
-- ============================================================

CREATE TABLE visitor_sessions (
    id           BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    public_token UUID        NOT NULL UNIQUE DEFAULT gen_random_uuid(),
    created_at   TIMESTAMPTZ NOT NULL DEFAULT now(),
    last_seen_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    -- DECISION: 保持期間は未決。期限切れ削除の目印として expires_at だけ用意する。
    expires_at   TIMESTAMPTZ
);
CREATE INDEX idx_visitor_sessions_expires ON visitor_sessions (expires_at);

CREATE TABLE visitor_session_preferences (
    visitor_session_id BIGINT      NOT NULL REFERENCES visitor_sessions (id) ON DELETE CASCADE,
    category_id        BIGINT      NOT NULL REFERENCES categories (id) ON DELETE CASCADE,
    created_at         TIMESTAMPTZ NOT NULL DEFAULT now(),
    PRIMARY KEY (visitor_session_id, category_id)
);

CREATE TABLE recommendation_requests (
    id                 BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    visitor_session_id BIGINT      NOT NULL REFERENCES visitor_sessions (id) ON DELETE CASCADE,
    radius_m           INTEGER     NOT NULL CHECK (radius_m > 0),
    -- DECISION: 位置情報は最小限にする方針のため、リクエスト位置は任意（NULL可）とする。
    request_location   geography(Point, 4326),
    requested_at       TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX idx_recommendation_requests_session ON recommendation_requests (visitor_session_id, requested_at);

CREATE TABLE recommendation_events (
    id                        BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    recommendation_request_id BIGINT      NOT NULL REFERENCES recommendation_requests (id) ON DELETE CASCADE,
    -- DECISION: 対象は place または content のちょうど一方（CHECKで保証）。
    place_id                  BIGINT      REFERENCES places (id) ON DELETE CASCADE,
    content_id                BIGINT      REFERENCES contents (id) ON DELETE CASCADE,
    -- DECISION: open_detail は content_views との二重計測リスクあり。役割整理が済むまで値だけ許容する。
    event_type                VARCHAR(30) NOT NULL CHECK (event_type IN ('impression', 'click', 'open_detail')),
    position                  INTEGER     CHECK (position IS NULL OR position >= 0),
    -- 重複計測防止（リロード・連続表示対策）
    idempotency_key           VARCHAR(100) NOT NULL UNIQUE,
    occurred_at               TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT recommendation_events_exactly_one_target CHECK (
        (place_id IS NOT NULL AND content_id IS NULL)
        OR (place_id IS NULL AND content_id IS NOT NULL)
    )
);
CREATE INDEX idx_recommendation_events_request ON recommendation_events (recommendation_request_id);
CREATE INDEX idx_recommendation_events_place   ON recommendation_events (place_id);
CREATE INDEX idx_recommendation_events_content ON recommendation_events (content_id);

CREATE TABLE recommendation_feedback (
    id                 BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    visitor_session_id BIGINT      NOT NULL REFERENCES visitor_sessions (id) ON DELETE CASCADE,
    place_id           BIGINT      REFERENCES places (id) ON DELETE CASCADE,
    content_id         BIGINT      REFERENCES contents (id) ON DELETE CASCADE,
    feedback_type      VARCHAR(30) NOT NULL CHECK (feedback_type IN ('not_interested', 'visited')),
    created_at         TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT recommendation_feedback_exactly_one_target CHECK (
        (place_id IS NOT NULL AND content_id IS NULL)
        OR (place_id IS NULL AND content_id IS NOT NULL)
    )
);
CREATE INDEX idx_recommendation_feedback_session ON recommendation_feedback (visitor_session_id);
CREATE INDEX idx_recommendation_feedback_place   ON recommendation_feedback (place_id);
CREATE INDEX idx_recommendation_feedback_content ON recommendation_feedback (content_id);

CREATE TABLE content_views (
    id                 BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    visitor_session_id BIGINT       NOT NULL REFERENCES visitor_sessions (id) ON DELETE CASCADE,
    content_id         BIGINT       NOT NULL REFERENCES contents (id) ON DELETE CASCADE,
    -- DECISION: 閲覧開始・進捗・完了などの段階分けは未決。文字列で保持し制約は付けない。
    view_stage         VARCHAR(30)  NOT NULL DEFAULT 'start',
    idempotency_key    VARCHAR(100) NOT NULL UNIQUE,
    viewed_at          TIMESTAMPTZ  NOT NULL DEFAULT now()
);
CREATE INDEX idx_content_views_content ON content_views (content_id, viewed_at);
CREATE INDEX idx_content_views_session ON content_views (visitor_session_id);

-- ============================================================
-- 監査ログ
-- ============================================================
-- subject_type / subject_id はポリモーフィック参照のため、外部キーでは保証できない。

CREATE TABLE activity_logs (
    id              BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id         BIGINT       REFERENCES users (id) ON DELETE SET NULL,
    organization_id BIGINT       REFERENCES organizations (id) ON DELETE SET NULL,
    action          VARCHAR(100) NOT NULL,
    subject_type    VARCHAR(100) NOT NULL,
    subject_id      BIGINT,
    metadata        JSONB,
    created_at      TIMESTAMPTZ  NOT NULL DEFAULT now()
);
CREATE INDEX idx_activity_logs_user    ON activity_logs (user_id, created_at);
CREATE INDEX idx_activity_logs_org     ON activity_logs (organization_id, created_at);
CREATE INDEX idx_activity_logs_subject ON activity_logs (subject_type, subject_id);

COMMIT;
