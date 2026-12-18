# ELK log monitoring

The admin log page keeps the existing local log viewer and adds a searchable
Elasticsearch event list. PHP writes each event to `logs/actions.jsonl` while
retaining the existing `logs/actions.log` format. Logstash tails the JSON Lines
file and indexes events into daily `sellshop-logs-YYYY.MM.dd` indices.
Existing plain-text entries in `actions.log` remain available in the local
viewer but are not backfilled into Elasticsearch; the structured index starts
with events written after this change.

## Start the stack

From `sell-shop-SPU` in PowerShell:

```powershell
docker compose --profile elk up -d app elasticsearch logstash kibana
docker compose --profile elk ps
```

The first start downloads the Elastic images. Elasticsearch uses 512 MB heap;
allow at least 4 GB of memory for Docker Desktop. The stack is intended for
local development: Elasticsearch security is disabled, and Elasticsearch and
Kibana ports are bound to `127.0.0.1`. Do not expose these services to an
untrusted network or use this configuration for production.

Open the application at `http://localhost:8080/sell-shop-SPU/` (or the
configured `APP_PORT`) and sign in as an administrator. The admin **Logs** page
queries Elasticsearch and still provides the original local file viewer.
Kibana is available at `http://localhost:5601` (or `KIBANA_PORT`).

On the first Kibana visit, create a data view:

1. Open **Stack Management → Data Views → Create data view**.
2. Set the name/pattern to `sellshop-logs-*`.
3. Select `@timestamp` as the time field and save.
4. Open **Discover** to search and filter the events.

The admin page's password-protected reset applies only to the selected local
text log. It does not erase indexed Elasticsearch events.

To confirm ingestion without signing in, request a page on the local website,
then query Elasticsearch:

```powershell
Invoke-RestMethod http://localhost:9200/sellshop-logs-*/_search `
  -Method Post -ContentType 'application/json' `
  -Body '{"size":1,"sort":[{"@timestamp":"desc"}]}'
```

Use `docker compose --profile elk logs elasticsearch logstash kibana` to
troubleshoot. The Logstash file input tracks its offset in the
`logstash-data` volume. To reindex the JSON log from its beginning, stop
Logstash and reset that volume only after understanding that it will cause the
events to be ingested again; existing Elasticsearch documents are not removed.

## References

- [Elasticsearch Docker installation](https://www.elastic.co/docs/deploy-manage/deploy/self-managed/install-elasticsearch-with-docker)
- [Run Elasticsearch in Docker for local development](https://www.elastic.co/docs/deploy-manage/deploy/self-managed/install-elasticsearch-docker-basic)
- [Logstash file input plugin](https://www.elastic.co/docs/reference/logstash/plugins/plugins-inputs-file)
- [Logstash JSON Lines codec](https://www.elastic.co/docs/reference/logstash/plugins/plugins-codecs-json_lines)
- [Kibana Docker installation](https://www.elastic.co/docs/deploy-manage/deploy/self-managed/install-kibana-with-docker)
