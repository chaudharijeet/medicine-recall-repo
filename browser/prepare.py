# Build a browser-only copy of the existing PHP project. Only include source templates.
from pathlib import Path
import re,json,sqlite3
root=Path('..')
schema='\n'.join(p.read_text() for p in sorted((root/'database').glob('*.sql')))
schema=schema.replace('BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT','INTEGER PRIMARY KEY AUTOINCREMENT').replace(' ENGINE=InnoDB','').replace('COLLATE utf8mb4_bin','COLLATE BINARY')
schema=re.sub(r'\b(BIGINT|SMALLINT|INT) UNSIGNED\b','INTEGER',schema)
schema=re.sub(r'\b(ENUM|SET)\([^)]+\)','TEXT',schema)
schema=re.sub(r'^    INDEX .*,\n','',schema,flags=re.M)
sqlite3.connect(':memory:').executescript(schema)
files={'schema.sql':schema}
for folder in ['app','views','public']:
 for p in (root/folder).glob('*.php'):
  if p.name=='health.php':continue
  source=p.read_text()
  if p.name=='database.php':
   source=source[:source.index('        $host =')] + '''        $exists=file_exists('/data/store.sqlite');
        $db = new PDO('sqlite:/data/store.sqlite', null, null, [
            PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
            PDO::ATTR_STRINGIFY_FETCHES=>false
        ]);
        $db->exec('PRAGMA foreign_keys=ON');
        if (!$exists) {
            $db->exec(file_get_contents('/www/schema.sql'));
        }
''' +source[source.index('    }\n    return $db;'):]
  source=source.replace("INSERT INTO workspaces () VALUES ()","INSERT INTO workspaces DEFAULT VALUES")
  if p.name=='domain.php':
   start=source.index("    run('INSERT INTO products")
   end=source.index('\n}',start)
   source=source[:start]+"""    run('INSERT INTO products (workspace_id,name,maker,form,art) VALUES (?,?,?,?,?)
        ON CONFLICT(workspace_id,name,maker,form) DO NOTHING',[$w,$name,$maker,$form,$art ?? FORMS[$form]]);
    return (int)one('SELECT id FROM products WHERE workspace_id=? AND name=? AND maker=? AND form=?',[$w,$name,$maker,$form])['id'];"""+source[end:]
  if p.name=='http.php':
   start=source.index("    run('INSERT INTO login_attempts")
   end=source.index("    validate(one('SELECT attempts",start)
   source=source[:start]+"""    run("INSERT INTO login_attempts (bucket) VALUES (?) ON CONFLICT (bucket) DO UPDATE SET
        attempts=CASE WHEN started<datetime('now','-10 minutes') THEN 1 ELSE MIN(attempts+1,100) END,
        started=CASE WHEN started<datetime('now','-10 minutes') THEN CURRENT_TIMESTAMP ELSE started END",[$bucket]);
"""+source[end:]
   source=source.replace("    session_name('dosemark');","    session_save_path('/state');\n    session_name('dosemark');")
  source=source.replace('NOW()', 'CURRENT_TIMESTAMP').replace(' FOR UPDATE','')
  if p.name=='layout.php':
   source=source.replace('Classroom demo · Fictional records and simulated alerts','Browser demo · Fictional records stored on this device').replace('    <button data-open="about">','    <a class="offline" href="./index.html" download="Dosemark.html"><?=icon(\'download\',16)?>Save offline copy</a>\n    <button data-open="about">')
   source=source.replace('<p>This is a college prototype.', '<p>This copy runs PHP with a local SQLite database inside your browser. Your sample records stay in this browser profile. This is a college prototype.')
   source=source.replace('    <a class="link separated" download href="/assets/classroom-kit.pdf">','    <a class="link separated" download href="/assets/classroom-kit.pdf">')
  source=source.replace('on this server','in this browser profile').replace('Keep a copy','Keep a copy')
  files[str(p.relative_to(root))]=source
Path('app.json').write_text(json.dumps(files))
