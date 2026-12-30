CREATE TABLE IF NOT EXISTS mochi_home_totals (
    week TEXT NOT NULL,
    language TEXT NOT NULL CHECK(language IN ('es','en')),
    event TEXT NOT NULL CHECK(event IN ('visit','voice','opened','finished','signup')),
    total INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY(week,language,event)
);
