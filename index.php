<?php
session_start();
if(!isset($_SESSION['uid'])){
    header('Location: welcome.php');
    exit;
}

require 'config.php';
$uid = $_SESSION['uid'];

$stmt = $pdo->prepare("SELECT * FROM tables WHERE user_id=? ORDER BY position ASC, id ASC");
$stmt->execute([$uid]);
$tables = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT * FROM guests WHERE user_id=?");
$stmt->execute([$uid]);
$guests = $stmt->fetchAll(PDO::FETCH_ASSOC);

usort($guests, function($a, $b){
    $pa = explode(" ", trim($a['name']));
    $pb = explode(" ", trim($b['name']));
    return strtolower(end($pa)) <=> strtolower(end($pb));
});
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Tvoji stolovi</title>

<style>
body { font-family: Arial; }
.top-menu { text-align:center; margin-bottom:20px; }
.top-menu a, .top-menu button {
    margin:0 12px; font-weight:bold; color:#0066cc;
    text-decoration:none; cursor:pointer; background:none;
    border:none; font-size:16px;
}
.top-menu button.plus-btn {
    color:white; background:#4CAF50; padding:2px 8px; border-radius:4px;
}

.drag-note { text-align:center; color:#666; font-size:14px; margin-top:-10px; }

.grid {
    display:grid;
    grid-template-columns:repeat(4,200px);
    gap:20px;
    padding:20px;
}
.table-box {
    border:2px solid #999; padding:10px; border-radius:10px;
    min-height:130px; text-align:center; background:white;
}
.table-box.dragging { opacity:0.3; }

.guest {
    padding:5px; margin:3px; border:1px solid #ccc;
    background:#eee; cursor:grab; font-size:14px;
}

.sidebar {
    position:fixed; right:10px; top:160px; width:220px;
    background:#fafafa; border:1px solid #ccc; padding:10px;
}

.remove-btn {
    color:red; font-weight:bold; text-decoration:none;
    margin-left:8px; font-size:18px;
}
.delete-btn {
    color:#000; background:#ffcccc; border:1px solid #cc0000;
    padding:2px 5px; border-radius:4px; text-decoration:none;
    font-size:12px; margin-left:8px;
}
.delete-btn:hover { background:#ff9999; }

.table-delete {
    color:#b30000; font-size:20px; font-weight:bold;
    text-decoration:none;
}

.full { border-color:red !important; }
</style>
</head>

<body>

<h1 style="text-align:center;">Tvoji stolovi</h1>

<p class="drag-note">🔄 Stolove i goste možete premještati metodom <b>drag & drop</b>.</p>

<div class="top-menu">
    <a href="add_table.php">Dodaj stol</a> |
    <button onclick="showGuestForm();" class="plus-btn">+</button>
    <span style="color:#0066cc;">Dodaj gosta</span> |
    <a href="logout.php">Logout</a> |
    <a href="print_pdf.php" target="_blank">📄 Ispis u PDF</a>
</div>

<div id="guestForm" style="display:none; text-align:center; margin-top:10px;">
    <input type="text" id="newGuestName" placeholder="Ime i prezime gosta" style="padding:5px; width:200px;">

    <button onclick="saveGuest()" style="padding:5px 10px; background:#4CAF50; color:white; border:none; border-radius:4px;">Spremi</button>
    <button onclick="hideGuestForm()" style="padding:5px 10px; background:#ccc; border:none; border-radius:4px;">Odustani</button>
</div>


<div class="grid" id="tableGrid">

<?php foreach($tables as $index => $t): ?>
<?php
$gostiZaStol = array_values(array_filter(
    $guests,
    fn($x)=>$x['table_id']==$t['id']
));
$occ = count($gostiZaStol);
$full = ($occ >= $t['seats']);
?>
<div class="table-box <?= $full ? 'full':'' ?>"
     draggable="true"
     data-type="table"
     data-id="<?= $t['id'] ?>"
     data-position="<?= $index ?>"
     ondragstart="dragStart(event)"
     ondragover="dragOver(event)"
     ondrop="handleDrop(event)"
     ondragend="dragEnd(event)"
     data-full="<?= $full ? '1':'0' ?>"
>

    <div style="display:flex; justify-content:center; align-items:center; gap:8px; margin-bottom:5px;">
        <b><?= htmlspecialchars($t['name']) ?></b>
        <a href="delete_table.php?id=<?= $t['id'] ?>" class="table-delete"
           onclick="return confirm('Obrisati ovaj stol?');">🗑</a>
    </div>

    Mjesta: <?= $t['seats'] ?><br>
    Zauzeto: <?= $occ ?> / <?= $t['seats'] ?><br><br>

    <?php foreach($gostiZaStol as $g): ?>
        <div style="display:flex; justify-content:space-between; align-items:center;">

            <div class="guest"
                 draggable="true"
                 data-type="guest"
                 data-gid="<?= $g['id'] ?>"
                 ondragstart="dragGuest(event)">
                <?= htmlspecialchars($g['name']) ?>
            </div>

            <a href="remove_from_table.php?id=<?= $g['id'] ?>" class="remove-btn">✖</a>
            <a href="delete_guest.php?id=<?= $g['id'] ?>" class="delete-btn"
               onclick="return confirm('Obrisati gosta?');">🗑</a>

        </div>
    <?php endforeach; ?>

</div>
<?php endforeach; ?>
</div>

<div class="sidebar">
<h3>Gosti bez stola</h3>

<?php
$bezStola = array_values(array_filter($guests, fn($x)=>!$x['table_id']));
?>

<?php foreach($bezStola as $g): ?>
    <div style="display:flex; justify-content:space-between; align-items:center;">
        <div class="guest"
             draggable="true"
             data-type="guest"
             data-gid="<?= $g['id'] ?>"
             ondragstart="dragGuest(event)">
            <?= htmlspecialchars($g['name']) ?>
        </div>

        <a href="delete_guest.php?id=<?= $g['id'] ?>" class="delete-btn"
           onclick="return confirm('Obrisati gosta?');">🗑</a>
    </div>
<?php endforeach; ?>
</div>

<script>
let dragMode = "";
let draggedTable = null;

function showGuestForm(){ document.getElementById('guestForm').style.display = 'block'; }
function hideGuestForm(){ document.getElementById('guestForm').style.display = 'none'; }

async function saveGuest(){
    let name = document.getElementById('newGuestName').value.trim();
    if(name === ""){ alert("Unesite ime gosta."); return; }

    let response = await fetch("add_guest_ajax.php", {
        method:"POST",
        body:new URLSearchParams({ name:name })
    });

    let result = await response.text();

    if(result === "ok") location.reload();
    else if(result === "exists") alert("Gost s tim imenom već postoji!");
    else alert("Greška pri dodavanju gosta.");
}

function dragStart(e){
    if(e.target.dataset.type === "table"){
        dragMode = "table";
        draggedTable = e.target;
        e.target.classList.add("dragging");
    }
}
function dragEnd(e){
    if(dragMode==="table"){
        draggedTable.classList.remove("dragging");
        draggedTable = null;
    }
}
function dragOver(e){
    e.preventDefault();
    if(dragMode!=="table") return;
    const target=e.currentTarget;
    const grid=document.getElementById("tableGrid");
    const dp=[...grid.children].indexOf(draggedTable);
    const tp=[...grid.children].indexOf(target);
    if(dp<tp) grid.insertBefore(draggedTable,target.nextSibling);
    else grid.insertBefore(draggedTable,target);
}
function handleDrop(e){
    if(dragMode==="table") dropTable();
    else dropGuest(e);
}
function dropTable(){
    let order=[];
    document.querySelectorAll(".table-box").forEach((box,i)=>order.push({id:box.dataset.id,position:i}));
    fetch("swap_tables.php",{method:"POST",body:JSON.stringify(order)});
}

function dragGuest(e){
    dragMode="guest";
    e.dataTransfer.setData("gid",e.target.dataset.gid);
}
async function dropGuest(e){
    if(e.currentTarget.dataset.full==="1"){ alert("Ovaj stol je pun!"); return; }

    let gid=e.dataTransfer.getData("gid");
    let tid=e.currentTarget.dataset.id;

    let res = await fetch("save_drop.php",{
        method:"POST",
        body:new URLSearchParams({gid:gid,tid:tid})
    });

    let txt=await res.text();
    if(txt==="full"){ alert("Stol je pun!"); return; }

    location.reload();
}
</script>

</body>
</html>
