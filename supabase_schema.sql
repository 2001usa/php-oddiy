-- Supabase da bu SQL ni ishlatib jadval yarating
-- Supabase Dashboard > SQL Editor ga kiring va pastdagi kodni joylashtiring

CREATE TABLE IF NOT EXISTS movies (
    id         BIGSERIAL PRIMARY KEY,
    title      TEXT NOT NULL,
    channel_id BIGINT NOT NULL,
    message_id BIGINT NOT NULL,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- Tezroq qidirish uchun index (ilik search uchun pg_trgm kerak)
CREATE EXTENSION IF NOT EXISTS pg_trgm;
CREATE INDEX IF NOT EXISTS idx_movies_title_trgm ON movies USING GIN (title gin_trgm_ops);

-- Misol qo'shish:
-- INSERT INTO movies (title, channel_id, message_id) VALUES ('Avengers', -1001234567890, 101);
-- INSERT INTO movies (title, channel_id, message_id) VALUES ('Spider-Man', -1001234567890, 102);
