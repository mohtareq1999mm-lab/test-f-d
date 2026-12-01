# Database

Content has no tables of its own: it reads the ads' content versions
(`AdContent` rows) from the Ads module's tables. If content ever needs its own
persistence, the migrations and any seeders or factories would belong in this
folder.
