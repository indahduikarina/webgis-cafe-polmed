<!DOCTYPE html>
<html>
<head>

    <title>WebGIS Cafe Polmed</title>

    <link rel="stylesheet"
    href="https://unpkg.com/leaflet/dist/leaflet.css"/>
    <link rel="stylesheet"
    href="https://unpkg.com/leaflet-routing-machine@latest/dist/leaflet-routing-machine.css"/>

    <style>

        body{
            margin:0;
            padding:0;
        }

        #map{
            width:100%;
            height:100vh;
        }

        .panel{
            position:absolute;
            top:10px;
            left:60px;
            z-index:1000;
            background:white;
            padding:12px;
            border-radius:10px;
            box-shadow:0 0 10px rgba(0,0,0,0.3);
            width:240px;
        }

        .panel h3{
            margin:0 0 10px 0;
        }

        .panel input,
        .panel select{
            width:220px;
            padding:8px;
            margin-bottom:8px;
        }

        .legend{
            position:absolute;
            bottom:20px;
            right:20px;
            z-index:1000;
            background:white;
            padding:10px;
            border-radius:10px;
            box-shadow:0 0 10px rgba(0,0,0,0.3);
        }

    </style>

</head>

<body>

<div class="panel">

    <h3>☕ WebGIS Cafe Polmed</h3>

    <input
        type="text"
        id="search"
        placeholder="Cari Nama Cafe">

    <br>

    <select id="kategori">
        <option value="">Semua Kategori</option>
        <option value="Ideal">Ideal</option>
        <option value="Cukup Ideal">Cukup Ideal</option>
        <option value="Kurang Ideal">Kurang Ideal</option>
    </select>

    <br>

    <select id="rating">
        <option value="">Semua Rating</option>
        <option value="4">Rating ≥ 4</option>
        <option value="3">Rating ≥ 3</option>
    </select>

    <hr>

    <button onclick="lokasiSaya()"
     style="
    width:220px;
    padding:10px;
    background:#28a745;
    color:white;
    border:none;
    border-radius:5px;
    cursor:pointer;
    margin-bottom:10px; ">📍 Lokasi Saya
 </button>

    <button onclick="cariCafeTerdekat()"
    style="
    width:220px;
    padding:10px;
    background:#007bff;
    color:white;
    border:none;
    border-radius:5px;
    cursor:pointer;
    margin-bottom:10px;">
    🔍 Cafe Terdekat
</button>
    <h4>📊 Statistik</h4>
<canvas
    id="chartCafe"
    width="220"
    height="220">
</canvas>

    🟢 Ideal :
    <span id="totalIdeal">0</span>
    <br><br>

    🟡 Cukup Ideal :
    <span id="totalCukup">0</span>
    <br><br>

    🔴 Kurang Ideal :
    <span id="totalKurang">0</span>

</div>

<div class="legend">
    <b>Legenda</b><br><br>

    🟢 Ideal<br>
    🟡 Cukup Ideal<br>
    🔴 Kurang Ideal
</div>

<div id="map"></div>

<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://unpkg.com/leaflet-routing-machine@latest/dist/leaflet-routing-machine.js"></script>

<script>

var map = L.map('map').setView([3.5615,98.6565],14);

var osm = L.tileLayer(
'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
{
    attribution:'© OpenStreetMap'
}
);

var satellite = L.tileLayer(
'https://mt1.google.com/vt/lyrs=s&x={x}&y={y}&z={z}',
{
    attribution:'Google Satellite'
}
);

var terrain = L.tileLayer(
'https://mt1.google.com/vt/lyrs=p&x={x}&y={y}&z={z}',
{
    attribution:'Google Terrain'
}
);

osm.addTo(map);

var baseMaps = {
    "OpenStreetMap": osm,
    "Satellite": satellite,
    "Terrain": terrain
};

L.control.layers(baseMaps).addTo(map);

let markers = [];
let cafeData = [];
let myLocation = null;
let routingControl = null;
let bufferCircle = null;
let nearestMarker = null;
let pieChart = null;

fetch('/cafe-data')
.then(response => response.json())
.then(data => {

    cafeData = data;

    tampilkanMarker(data);

});

function tampilkanMarker(data)
{
    markers.forEach(marker=>{
        map.removeLayer(marker);
    });

    markers = [];

    let ideal = 0;
    let cukup = 0;
    let kurang = 0;

    data.forEach(cafe => {

        let warna = "blue";

        if(cafe.kategori === "Ideal")
        {
            warna = "green";
            ideal++;
        }
        else if(cafe.kategori === "Cukup Ideal")
        {
            warna = "orange";
            cukup++;
        }
        else
        {
            warna = "red";
            kurang++;
        }

        let icon = L.icon({

            iconUrl:
            "https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-"+warna+".png",

            shadowUrl:
            "https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png",

            iconSize:[25,41],
            iconAnchor:[12,41],
            popupAnchor:[1,-34]

        });

        let marker = L.marker(
        [
            cafe.lat,
            cafe.lng
        ],
        {
            icon:icon
        })
        .addTo(map);

        marker.on('click',function(){
            tampilBuffer(
        cafe.lat,
        cafe.lng,
        cafe.nama_kafe
    );

});
        marker.bindPopup(
            `
    <center>
        <img
            src="/foto/${cafe.foto}"
            width="200"
            style="border-radius:10px;">
    </center>

    <hr>

    <b>${cafe.nama_kafe}</b><br>

    <b>Kategori :</b> ${cafe.kategori}<br>
    <b>Rating :</b> ${cafe.rating}<br>
    <b>Wifi :</b> ${cafe.wifi}<br>
    <b>Harga :</b> ${cafe.harga}<br>
    <b>Parkir :</b> ${cafe.parkir}<br>
    <b>Jam Buka :</b> ${cafe.jam_buka}<br>
    <b>Jam Tutup :</b> ${cafe.jam_tutup}
        <br><br>

        <button
        onclick="buatRute(${cafe.lat},${cafe.lng})"
        style="
        background:#28a745;
        color:white;
        border:none;
        padding:8px;
        border-radius:5px;
        cursor:pointer;
        width:100%;
        ">
        🧭 Rute ke Cafe
        </button>
        `)

        markers.push(marker);

    });

    document.getElementById("totalIdeal").innerHTML = ideal;
    document.getElementById("totalCukup").innerHTML = cukup;
    document.getElementById("totalKurang").innerHTML = kurang;

    updateChart(
    ideal,
    cukup,
    kurang
);

}

function filterData()
{
    let keyword =
    document.getElementById('search')
    .value.toLowerCase();

    let kategori =
    document.getElementById('kategori')
    .value;

    let rating =
    document.getElementById('rating')
    .value;

    let hasil = cafeData.filter(cafe => {

        let cocokNama =
        cafe.nama_kafe
        .toLowerCase()
        .includes(keyword);

        let cocokKategori =
        kategori === ''
        ||
        cafe.kategori === kategori;

        let cocokRating =
        rating === ''
        ||
        parseFloat(cafe.rating)
        >= parseFloat(rating);

        return cocokNama
        &&
        cocokKategori
        &&
        cocokRating;

    });

    tampilkanMarker(hasil);
}

document
.getElementById('search')
.addEventListener('keyup',filterData);

document
.getElementById('kategori')
.addEventListener('change',filterData);

document
.getElementById('rating')
.addEventListener('change',filterData);

function lokasiSaya()
{
    if(navigator.geolocation)
    {
        navigator.geolocation.getCurrentPosition(function(pos){

            let lat = pos.coords.latitude;
            let lng = pos.coords.longitude;

            myLocation = [lat,lng];

            map.setView([lat,lng],16);

            L.marker([lat,lng])
            .addTo(map)
            .bindPopup("📍 Lokasi Saya")
            .openPopup();

        });
    }
    else
    {
        alert("Geolocation tidak didukung browser");
    }
}

function tampilBuffer(lat,lng,nama)
{
    if(bufferCircle)
    {
        map.removeLayer(bufferCircle);
    }

    bufferCircle = L.circle(
        [lat,lng],
        {
            color:'blue',
            fillColor:'#4da6ff',
            fillOpacity:0.2,
            radius:500
        }
    ).addTo(map);

    bufferCircle.bindPopup(
        "Radius 500 Meter dari " + nama
    );
}

function buatRute(lat,lng)
{
    if(!myLocation)
    {
        alert("Klik Lokasi Saya terlebih dahulu");
        return;
    }

    if(routingControl)
    {
        map.removeControl(routingControl);
    }

    routingControl = L.Routing.control({
        waypoints:[
            L.latLng(myLocation[0],myLocation[1]),
            L.latLng(lat,lng)
        ],
        routeWhileDragging:false
    }).addTo(map);
}
function cariCafeTerdekat()
{
    if(!myLocation)
    {
        alert("Klik Lokasi Saya terlebih dahulu");
        return;
    }

    let jarakTerdekat = 999999;
    let cafeTerdekat = null;

    cafeData.forEach(cafe => {

        let jarak =
        map.distance(
            myLocation,
            [cafe.lat,cafe.lng]
        );

        if(jarak < jarakTerdekat)
        {
            jarakTerdekat = jarak;
            cafeTerdekat = cafe;
        }

    });

    if(cafeTerdekat)
    {
        map.setView(
            [cafeTerdekat.lat,cafeTerdekat.lng],
            17
        );

        alert(
            "Cafe Terdekat : "
            + cafeTerdekat.nama_kafe
            + "\nJarak : "
            + (jarakTerdekat/1000).toFixed(2)
            + " Km"
        );
    }
}

function updateChart(ideal,cukup,kurang)
{
    let ctx =
    document
    .getElementById('chartCafe')
    .getContext('2d');

    if(pieChart)
    {
        pieChart.destroy();
    }

    pieChart = new Chart(ctx, {

        type:'pie',

        data:{
            labels:[
                'Ideal',
                'Cukup Ideal',
                'Kurang Ideal'
            ],

            datasets:[{
                data:[
                    ideal,
                    cukup,
                    kurang
                ],

                backgroundColor:[
                    '#28a745',
                    '#ffc107',
                    '#dc3545'
                ]
            }]
        }

    });
}
</script>

</body>
</html>