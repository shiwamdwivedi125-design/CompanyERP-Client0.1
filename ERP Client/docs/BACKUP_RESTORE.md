# Backup & Restore Procedures

## 1. Oracle Database (Production Primary)
### Export Backup (Data Pump `expdp`)
```bash
expdp ledgercore/StrongOraclePass@//localhost:1521/FREEPDB1 \
  DIRECTORY=DATA_PUMP_DIR \
  DUMPFILE=ledgercore_%DATE%.dmp \
  LOGFILE=ledgercore_exp.log \
  SCHEMAS=ledgercore
```
### Restore (`impdp`)
```bash
impdp ledgercore/StrongOraclePass@//localhost:1521/FREEPDB1 \
  DIRECTORY=DATA_PUMP_DIR \
  DUMPFILE=ledgercore_YYYYMMDD.dmp \
  TABLE_EXISTS_ACTION=REPLACE
```

## 2. Local SQLite Snapshot (`artisan backup`)
```bash
php artisan backup
```
Snapshots are saved to `storage/backups/backup_YYYYMMDD_HHMMSS.sqlite`. To restore, stop the server and copy the snapshot back to `storage/database/erp.sqlite`.

## 3. Uploaded Documents Backup
Back up `storage/uploads/` alongside database snapshots so expense receipts, invoice attachments, and imported CSV bank statements remain recoverable.
