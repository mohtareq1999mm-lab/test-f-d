# Actions

Search is read-only: it composes queries and ranks results, and those live in
the module's repositories and services. There is no write operation for an
Action to own. If search ever records something, such as saving a search or
logging a query, that single write step would belong in this folder.
