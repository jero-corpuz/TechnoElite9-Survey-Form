document.addEventListener("DOMContentLoaded", function() {
    var el = document.getElementById('e9RadarChart');
    if (!el) return;
    var ctx = el.getContext('2d');
    var labels = e9DashboardConfig.labels;
    var dataSelf = e9DashboardConfig.data_self;
    var dataManager = e9DashboardConfig.data_manager;
    var dataPeers = e9DashboardConfig.data_peers;
    var dataWoSelf = e9DashboardConfig.data_wo_self;
    if (labels.length === 0) return;

    new Chart(ctx, {
        type: 'radar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Self',
                    data: dataSelf,
                    backgroundColor: 'rgba(54, 162, 235, 0.1)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 2,
                    pointBackgroundColor: 'rgba(54, 162, 235, 1)'
                },
                {
                    label: 'Manager',
                    data: dataManager,
                    backgroundColor: 'rgba(255, 159, 64, 0.1)',
                    borderColor: 'rgba(255, 159, 64, 1)',
                    borderWidth: 2,
                    pointBackgroundColor: 'rgba(255, 159, 64, 1)'
                },
                {
                    label: 'Peers',
                    data: dataPeers,
                    backgroundColor: 'rgba(124, 189, 75, 0.1)', // Matches the green tone from user's sample
                    borderColor: 'rgba(124, 189, 75, 1)',
                    borderWidth: 2,
                    pointBackgroundColor: 'rgba(124, 189, 75, 1)'
                },
                {
                    label: 'Average w/o Self',
                    data: dataWoSelf,
                    backgroundColor: 'rgba(232, 62, 140, 0.1)', // Matches the pink tone from user's sample
                    borderColor: 'rgba(232, 62, 140, 1)',
                    borderWidth: 2,
                    pointBackgroundColor: 'rgba(232, 62, 140, 1)'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            scales: {
                r: {
                    min: 0, max: 5,
                    ticks: { stepSize: 1, backdropColor: 'transparent', display: false },
                    grid: { color: '#eee' },
                    angleLines: { color: '#eee' },
                    pointLabels: { font: { size: 10, weight: '600' } }
                }
            },
            plugins: { 
                legend: { 
                    display: true,
                    position: 'top',
                    labels: {
                        usePointStyle: true,
                        boxWidth: 8,
                        padding: 20
                    }
                } 
            }
        }
    });
});
