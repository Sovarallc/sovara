<?php
declare(strict_types=1);

/**
 * Sovara Command Center.
 * Original implementation for the Sovara database; does not load the imported
 * WoWonder/Yikaku .phtml files or their unrelated globals.
 */
function console_groups(): array {
    return [
        'OPERATIONS' => [
            'overview'=>['Dashboard','chart'],
            'nations'=>['Nation Directory','flag'],
            'applications'=>['Nation Proposals','file'],
            'users'=>['Player Accounts','users'],
            'reports'=>['Reports & Moderation','shield'],
        ],
        'WORLD MANAGEMENT' => [
            'nation'=>['Founding Nation','crown'],
            'map'=>['World Atlas','globe'],
            'map-studio'=>['Map Studio','globe'],
            'laws'=>['Legislation','scroll'],
            'news'=>['Newsroom','file'],
        ],
        'PLATFORM' => [
            'studio'=>['Website Studio','file'],
            'branding'=>['Branding & Design','spark'],
            'settings'=>['Site Settings','settings'],
        ],
        'SECURITY & TOOLS' => [
            'system'=>['System Status','settings'],
            'audit'=>['Activity Log','book'],
        ],
    ];
}
function console_tab_names(): array {
    $result=[];
    foreach (console_groups() as $items) foreach($items as $key=>$value) $result[$key]=$value[0];
    return $result;
}
function console_metric(string $table, string $where='1=1'): int {
    $queries=[
        'users'=>'SELECT COUNT(*) FROM users WHERE '.$where,
        'nations'=>'SELECT COUNT(*) FROM nations WHERE '.$where,
        'applications'=>'SELECT COUNT(*) FROM applications WHERE '.$where,
        'articles'=>'SELECT COUNT(*) FROM articles WHERE '.$where,
        'laws'=>'SELECT COUNT(*) FROM laws WHERE '.$where,
        'pages'=>'SELECT COUNT(*) FROM site_pages WHERE '.$where,
        'reports'=>'SELECT COUNT(*) FROM community_reports WHERE '.$where
    ];
    if(!array_key_exists($table,$queries)) return 0;
    // where is supplied only by this file's hardcoded conditions, never user input.
    return (int)db()->query($queries[$table])->fetchColumn();
}
function console_reports_available(): bool {
    try { db()->query('SELECT 1 FROM community_reports LIMIT 0'); return true; }
    catch (Throwable $exception) { return false; }
}
function console_start(string $tab, array $owner): void {
    $labels=console_tab_names();
    $title=$labels[$tab]??'Dashboard';
    echo '<div class="scc-shell"><aside class="scc-sidebar" id="scc-sidebar">';
    echo '<div class="scc-logo"><div class="scc-monogram">S</div><div><strong>SOVARA</strong><small>CENTRAL ADMINISTRATION</small></div></div>';
    echo '<div class="scc-search"><label for="scc-search-input" class="sr-only">Filter administrative pages</label><input id="scc-search-input" type="search" placeholder="Search administration…" autocomplete="off"></div>';
    echo '<nav class="scc-menu" aria-label="Sovara administration">';
    foreach(console_groups() as $group=>$items) {
        echo '<div class="scc-group"><div class="scc-group-title">'.e($group).'</div>';
        foreach($items as $key=>[$name,$ico]) {
            $current=$key===$tab?' active':'';
            $href=e(route_url('admin',['tab'=>$key]));
            $count='';
            if($key==='applications') $count=(string)console_metric('applications','status="pending"');
            if($key==='reports' && console_reports_available()) $count=(string)console_metric('reports','status="open"');
            echo '<a class="scc-link'.$current.'" href="'.$href.'" '.($current?'aria-current="page"':'').'>'.icon($ico,18).'<span>'.e($name).'</span>'.($count!==''?'<b>'.e($count).'</b>':'').'</a>';
        }
        echo '</div>';
    }
    echo '</nav><div class="scc-bottom"><a href="'.e(route_url('home')).'">'.icon('home',17).' View Public Site</a>';
    echo '<div class="scc-identity">'.icon('crown',18).'<span>'.e($owner['username']).'<small>Platform owner</small></span></div></div></aside>';
    echo '<section class="scc-main"><header class="scc-top"><button type="button" id="scc-menu-toggle" aria-label="Toggle administration menu" aria-expanded="false">☰</button><div class="scc-breadcrumb">SOVARA / CENTRAL ADMINISTRATION / <strong>'.e($title).'</strong></div><div class="scc-status"><span class="scc-green"></span> OWNER CONTROL</div></header>';
    echo '<div class="scc-content"><div class="scc-heading"><div><span>ADMINISTRATION</span><h1>'.e($title).'</h1><p>'.e($tab==='overview'?'Overview of the persistent world and platform operations.':'Manage the '.strtolower($title).' of Sovara.').'</p></div><span class="scc-protected">'.icon('shield',17).' Owner only</span></div>';
}
function console_end(): void { echo '</div></section></div>'; }
function console_figure(string $name,int $value,string $icon,string $hint): void {
    echo '<article class="scc-figure"><div class="scc-figure-label">'.icon($icon,21).'<span>'.e($name).'</span></div><strong>'.fmt($value).'</strong><small>'.e($hint).'</small></article>';
}
function console_overview(): void {
    $users=console_metric('users');
    $countries=console_metric('nations');
    $pending=console_metric('applications','status="pending"');
    $stories=console_metric('articles','is_published=1');
    $pages=console_metric('pages','published=1');
    $reports=console_reports_available()?console_metric('reports','status="open"'):0;
    echo '<div class="scc-warning">FOUNDING BUILD: Sovara is in active development. Payments, automated nation creation, and the simulation economy are not yet enabled.</div>';
    echo '<div class="scc-stats">';
    console_figure('TOTAL PLAYERS',$users,'users','Registered accounts');
    console_figure('RECOGNIZED NATIONS',$countries,'flag','Database records');
    console_figure('NATION PROPOSALS',$pending,'file','Awaiting owner review');
    console_figure('PUBLISHED NEWS',$stories,'book','Visible dispatches');
    console_figure('PUBLIC PAGES',$pages,'file','Published custom pages');
    console_figure('OPEN REPORTS',$reports,'shield','Pending moderation');
    echo '</div><div class="scc-columns"><section class="panel scc-chart-panel"><div class="panel-title">'.icon('chart').'<h2>Player Registration · Last 12 Months</h2></div>';
    $rows=all_rows('SELECT DATE_FORMAT(created_at,"%Y-%m") AS month, COUNT(*) AS total FROM users WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 11 MONTH) GROUP BY DATE_FORMAT(created_at,"%Y-%m") ORDER BY month');
    $values=[];foreach($rows as $row)$values[$row['month']]=(int)$row['total'];
    $counts=[];$max=1;
    for($n=11;$n>=0;$n--) {
        $month=date('Y-m',strtotime('first day of this month -'.$n.' months'));
        $counts[$month]=$values[$month]??0;$max=max($max,$counts[$month]);
    }
    echo '<div class="scc-bar-chart" role="img" aria-label="Monthly registered player counts">';
    foreach($counts as $month=>$number) {
        $height=max(3,round($number/$max*100));
        echo '<div class="scc-chart-column"><div class="scc-chart-number">'.fmt($number).'</div><div class="scc-chart-track"><div class="scc-chart-fill" style="height:'.$height.'%"></div></div><small>'.e(date('M',strtotime($month.'-01'))).'</small></div>';
    }
    echo '</div></section><section class="panel"><div class="panel-title">'.icon('compass').'<h2>Quick Actions</h2></div><div class="scc-actions">';
    foreach(['applications'=>'Review proposals','users'=>'Manage players','map'=>'Update world map','news'=>'Publish dispatch','studio'=>'Edit website','system'=>'Check system status'] as $id=>$label) {
        echo '<a href="'.e(route_url('admin',['tab'=>$id])).'">'.e($label).icon('arrow',16).'</a>';
    }
    echo '</div></section></div>';
    echo '<section class="panel scc-recent"><div class="panel-title">'.icon('book').'<h2>Recent Administrative Activity</h2></div>';
    $logs=all_rows('SELECT a.action,a.subject,a.created_at,u.username FROM audit_log a LEFT JOIN users u ON u.id=a.actor_id ORDER BY a.id DESC LIMIT 8');
    if(!$logs) echo '<p class="muted">No administrative actions recorded yet.</p>';
    foreach($logs as $log) echo '<div class="scc-log-row"><span>'.e($log['action']).'<small>'.e($log['subject']??'').'</small></span><span>'.e(substr($log['created_at'],0,16)).' · '.e($log['username']??'System').'</span></div>';
    echo '</section>';
}
function console_nations(): void {
    $records=all_rows('SELECT n.id,n.name,n.government_type,n.capital,n.acreage,n.npc_population,n.peace_mode,n.is_founder,COUNT(c.id) AS human_citizens FROM nations n LEFT JOIN citizenships c ON c.nation_id=n.id GROUP BY n.id,n.name,n.government_type,n.capital,n.acreage,n.npc_population,n.peace_mode,n.is_founder ORDER BY n.is_founder DESC,n.name LIMIT 150');
    echo '<section class="panel"><div class="panel-title">'.icon('flag').'<h2>Registered Nations</h2></div><p class="muted">Read-only jurisdiction overview. Founding nation settings and applications can be managed in their respective sections. Approval does not create land.</p>';
    echo '<div class="table-scroll"><table class="data-table"><thead><tr><th>Nation</th><th>Government</th><th>Capital</th><th>Area (acres)</th><th>Human citizens</th><th>NPCs</th><th>Peace mode</th></tr></thead><tbody>';
    foreach($records as $n) {
        echo '<tr><td><strong>'.e($n['name']).'</strong>'.((int)$n['is_founder']?'<br><small>Founding nation</small>':'').'</td><td>'.e($n['government_type']).'</td><td>'.e($n['capital']).'</td><td>'.fmt($n['acreage']).'</td><td>'.fmt($n['human_citizens']).'</td><td>'.fmt($n['npc_population']).'</td><td>'.((int)$n['peace_mode']?'Enabled':'Disabled').'</td></tr>';
    }
    echo '</tbody></table></div></section>';
}
function console_users(): void {
    $query=trim((string)($_GET['q']??''));
    if(ulen($query)>80)$query=uslice($query,80);
    $page=max(1,min(1000,(int)($_GET['p']??1)));$limit=30;$offset=($page-1)*$limit;
    $filter=$query!==''?' WHERE username LIKE ? OR email LIKE ?':'';
    $args=$query!==''?['%'.$query.'%','%'.$query.'%']:[];
    $stmt=db()->prepare('SELECT id,username,email,role,created_at,last_login_at FROM users'.$filter.' ORDER BY id DESC LIMIT '.$limit.' OFFSET '.$offset);
    $stmt->execute($args);$users=$stmt->fetchAll();
    echo '<section class="panel"><div class="panel-title">'.icon('users').'<h2>Account Directory & Staff Permissions</h2></div>';
    echo '<form method="get" class="scc-filter"><input type="hidden" name="r" value="admin"><input type="hidden" name="tab" value="users"><label for="account-search">Find by username or email</label><input id="account-search" type="search" name="q" value="'.e($query).'" maxlength="80" placeholder="Search players"><button class="btn outline">Search</button></form>';
    echo '<div class="table-scroll"><table class="data-table"><thead><tr><th>Player</th><th>Created</th><th>Last Login</th><th>Role</th><th>Staff Access</th></tr></thead><tbody>';
    foreach($users as $u) {
        echo '<tr><td><strong>'.e($u['username']).'</strong><small class="scc-subline">'.e($u['email']).'</small></td><td>'.e(substr($u['created_at'],0,10)).'</td><td>'.e($u['last_login_at']??'Never').'</td><td>'.e($u['role']).'</td><td>';
        if($u['role']==='owner') echo '<span class="pill">Owner (locked)</span>';
        else {
            echo '<form class="scc-role-form" method="post">'.csrf_field().form_action('owner-console-role').'<input type="hidden" name="user_id" value="'.(int)$u['id'].'"><select name="new_role" aria-label="Role for '.e($u['username']).'">';
            foreach(['player','moderator','admin'] as $role) echo '<option value="'.$role.'" '.($role===$u['role']?'selected':'').'>'.ucfirst($role).'</option>';
            echo '</select><input type="password" name="owner_password" required autocomplete="current-password" placeholder="Owner password" aria-label="Confirm owner password"><button class="btn outline small">Apply</button></form>';
        }
        echo '</td></tr>';
    }
    echo '</tbody></table></div><div class="scc-pager">';
    if($page>1)echo '<a class="btn outline small" href="'.e(route_url('admin',['tab'=>'users','q'=>$query,'p'=>$page-1])).'">Previous</a>';
    echo '<span>Page '.(int)$page.'</span>';
    if(count($users)===$limit)echo '<a class="btn outline small" href="'.e(route_url('admin',['tab'=>'users','q'=>$query,'p'=>$page+1])).'">Next</a>';
    echo '</div><p class="fineprint">Changes require the platform owner password and are recorded in the activity log. Owner accounts cannot be changed here. Administrative roles do not grant ownership of countries or the SCAS.</p></section>';
}
function console_system(): void {
    $checks=[
        'PHP version'=>PHP_VERSION,
        'PDO MySQL extension'=>extension_loaded('pdo_mysql')?'Available':'Missing',
        'Secure random bytes'=>function_exists('random_bytes')?'Available':'Missing',
        'Database connection'=>'Connected',
        'World Atlas geography'=>is_file(APP_PUBLIC.'/assets/map/world.geojson')?'Present':'Missing',
        'Application configuration'=>is_file(APP_PRIVATE.'/config.php')?'Outside public webroot (verify deployment)':'Missing',
        'Site content directory'=>is_dir(APP_PUBLIC.'/assets/uploads')?'Present':'Missing',
        'PHP error log setting'=>ini_get('log_errors')?'Enabled':'Disabled',
        'Server HTTPS'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off'?'Detected':'Not detected; confirm proxy TLS',
        'Nation checkout'=>'Not implemented',
        'Dynamic terrain generator'=>'Not implemented'
    ];
    echo '<div class="scc-warning">These checks inspect the current PHP request, not Hostinger infrastructure. No external service or production payment tests are performed.</div>';
    echo '<section class="panel"><div class="panel-title">'.icon('settings').'<h2>Runtime Diagnostics</h2></div><div class="scc-diagnostics">';
    foreach($checks as $name=>$value)echo '<div><span>'.e($name).'</span><strong>'.e($value).'</strong></div>';
    echo '</div></section>';
    echo '<section class="panel"><div class="panel-title">'.icon('shield').'<h2>Deployment Safety</h2></div><p class="muted">Only <code>public_html</code> belongs under the website document root. Keep <code>sovara_private</code> and the imported reference admin-panel files outside the public root. The uploaded WoWonder-style templates are incompatible with Sovara and must not be executed as Sovara routes.</p><p class="muted">Use Website Studio for approved content edits. Keep separate Hostinger and GitHub backups, and complete security review before enabling public registration.</p></section>';
}
function console_reports(): void {
    if(!console_reports_available()) {
        echo '<section class="panel"><h2>Reports table not installed</h2><p>Run <code>docs/MIGRATIONS/003_COMMAND_CENTER.sql</code> against the existing Sovara database before using reporting. Do not rerun the full installer.</p></section>';
        return;
    }
    $records=all_rows('SELECT r.*,u.username FROM community_reports r JOIN users u ON u.id=r.reporter_id ORDER BY FIELD(r.status,"open","reviewing","resolved","dismissed"),r.id DESC LIMIT 100');
    echo '<section class="panel"><div class="panel-title">'.icon('shield').'<h2>Community Reports & Review Queue</h2></div><p class="muted">Real player-submitted reports. Review each report before changing its status. This does not automatically penalize accounts.</p>';
    if(!$records)echo '<p class="muted">No submitted reports.</p>';
    foreach($records as $r) {
        echo '<div class="scc-report"><div><strong>#'.(int)$r['id'].' · '.e($r['subject']).'</strong><small>'.e($r['category']).' · '.e($r['username']).' · '.e($r['created_at']).' · Status: '.e($r['status']).'</small></div>';
        echo '<p>'.nl2br(e($r['details'])).'</p>';
        echo '<form method="post">'.csrf_field().form_action('owner-console-report').'<input type="hidden" name="report_id" value="'.(int)$r['id'].'"><label>Status <select name="status">';
        foreach(['open','reviewing','resolved','dismissed'] as $status)echo '<option value="'.$status.'" '.($status===$r['status']?'selected':'').'>'.ucfirst($status).'</option>';
        echo '</select></label><button class="btn outline small">Update Status</button></form></div>';
    }
    echo '</section>';
}
function console_public_report(): void {
    echo '<section class="panel form-panel"><div class="panel-title">'.icon('shield').'<h2>Submit a report</h2></div><p>Report player misconduct, suspicious activity, broken content, or technical problems to Sovara administrators. Do not include passwords, bank details, or other secrets.</p><form method="post" class="stack">'.csrf_field().form_action('submit-report').'<label>Category<select name="category"><option value="player">Player conduct</option><option value="nation">Nation or government</option><option value="content">Site content</option><option value="technical">Technical problem</option><option value="other">Other</option></select></label><label>Subject<input name="subject" required maxlength="160" minlength="5"></label><label>Details<textarea name="details" rows="8" required minlength="10" maxlength="2500"></textarea></label><button type="submit" class="btn gold">Submit report</button></form></section>';
}
function console_handle_action(string $action, array $owner): never {
    try {
        if($action==='owner-console-role') {
            $target=(int)($_POST['user_id']??0);
            $role=(string)($_POST['new_role']??'');
            if($target<1||$target===(int)$owner['id']||!in_array($role,['player','moderator','admin'],true))throw new RuntimeException('Invalid target or role.');
            studio_password_check($owner,(string)($_POST['owner_password']??''));
            $stmt=db()->prepare("UPDATE users SET role=? WHERE id=? AND role<>'owner'");
            $stmt->execute([$role,$target]);
            if($stmt->rowCount()===0)throw new RuntimeException('No eligible account was changed.');
            audit((int)$owner['id'],'change_user_role',(string)$target.':'.$role);
            flash('Staff role updated.');
            redirect('admin',['tab'=>'users']);
        }
        if($action==='owner-console-report') {
            if(!console_reports_available())throw new RuntimeException('Reports migration is required.');
            $id=(int)($_POST['report_id']??0);
            $status=(string)($_POST['status']??'');
            if($id<1||!in_array($status,['open','reviewing','resolved','dismissed'],true))throw new RuntimeException('Invalid report status.');
            $stmt=db()->prepare('UPDATE community_reports SET status=?,reviewed_by=?,reviewed_at=NOW() WHERE id=?');
            $stmt->execute([$status,$owner['id'],$id]);
            audit((int)$owner['id'],'review_report',(string)$id.':'.$status);
            flash('Report review saved.');
            redirect('admin',['tab'=>'reports']);
        }
        throw new RuntimeException('Unknown administration action.');
    } catch(Throwable $e) {
        error_log('[Sovara console] '.$e->getMessage());
        flash($e->getMessage(),'error');
        redirect('admin',['tab'=>$action==='owner-console-role'?'users':'reports']);
    }
}
function console_submit_report(): never {
    $u=require_login();
    if(!console_reports_available()){flash('Reporting is currently unavailable.','error');redirect('report');}
    $category=(string)($_POST['category']??'');
    $subject=trim((string)($_POST['subject']??''));
    $details=trim((string)($_POST['details']??''));
    if(!in_array($category,['player','nation','content','technical','other'],true)||ulen($subject)<5||ulen($subject)>160||ulen($details)<10||ulen($details)>2500) {
        flash('Please provide a valid category, subject and report details.','error');redirect('report');
    }
    $count=row('SELECT COUNT(*) AS n FROM community_reports WHERE reporter_id=? AND created_at>DATE_SUB(NOW(),INTERVAL 24 HOUR)',[$u['id']]);
    if((int)($count['n']??0)>=3){flash('Report limit reached. Please try again later.','error');redirect('report');}
    $stmt=db()->prepare('INSERT INTO community_reports(reporter_id,category,subject,details) VALUES (?,?,?,?)');
    $stmt->execute([$u['id'],$category,$subject,$details]);
    flash('Report submitted to the Sovara administration.');
    redirect('dashboard');
}
