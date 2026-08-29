/**
 * Chart.js configurations for Deep Healthcare Admin Analytics Dashboard
 */

$(document).ready(function() {
    if (document.getElementById('revenueChart')) {
        $.ajax({
            url: 'analytics.php',
            type: 'GET',
            data: { action: 'get_chart_data' },
            dataType: 'json',
            success: function(data) {
                renderRevenueChart(data.revenue);
                renderAppointmentStatusChart(data.appointments);
                renderPatientGrowthChart(data.patients_growth);
                renderSpecializationChart(data.doctors_specialization);
                
                // New Enterprise Charts
                renderHospitalChart(data.hospitals_data);
                renderTopDoctorsTable(data.top_doctors);
            },
            error: function() {
                console.error("Failed to load analytics data.");
            }
        });
    }

    function renderRevenueChart(revenueData) {
        const labels = revenueData.map(item => item.month_name);
        const totals = revenueData.map(item => parseFloat(item.total));

        new Chart(document.getElementById('revenueChart'), {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Gross Income (INR)',
                    data: totals,
                    borderColor: '#0d8a72',
                    backgroundColor: 'rgba(13, 138, 114, 0.1)',
                    tension: 0.3,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }

    function renderAppointmentStatusChart(appData) {
        const labels = appData.map(item => item.status.charAt(0).toUpperCase() + item.status.slice(1));
        const counts = appData.map(item => parseInt(item.count));

        new Chart(document.getElementById('appointmentStatusChart'), {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: counts,
                    backgroundColor: [
                        '#dd6b20', // pending (orange)
                        '#0d8a72', // confirmed (teal)
                        '#38a169', // completed (green)
                        '#e53e3e', // cancelled (red)
                        '#3182ce'  // rescheduled (blue)
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
    }

    function renderPatientGrowthChart(growthData) {
        const labels = growthData.map(item => item.month_name);
        const counts = growthData.map(item => parseInt(item.count));

        new Chart(document.getElementById('patientGrowthChart'), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'New Patients Registered',
                    data: counts,
                    backgroundColor: '#3182ce',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }

    function renderSpecializationChart(specData) {
        const labels = specData.map(item => item.specialization);
        const counts = specData.map(item => parseInt(item.count));

        new Chart(document.getElementById('specializationChart'), {
            type: 'polarArea',
            data: {
                labels: labels,
                datasets: [{
                    data: counts,
                    backgroundColor: [
                        'rgba(13, 138, 114, 0.7)',
                        'rgba(49, 130, 206, 0.7)',
                        'rgba(221, 107, 32, 0.7)',
                        'rgba(56, 161, 105, 0.7)'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
    }

    function renderHospitalChart(hospData) {
        if (!document.getElementById('hospitalChart')) return;
        
        const labels = hospData.map(item => item.hospital_name);
        const appointments = hospData.map(item => parseInt(item.count));
        const revenues = hospData.map(item => parseFloat(item.total_revenue));

        new Chart(document.getElementById('hospitalChart'), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Appointments',
                        data: appointments,
                        backgroundColor: '#3182ce',
                        yAxisID: 'y'
                    },
                    {
                        label: 'Revenue (INR)',
                        data: revenues,
                        backgroundColor: '#38a169',
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: { display: true, text: 'Consultations Count' }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        grid: { drawOnChartArea: false },
                        title: { display: true, text: 'Revenue (INR)' }
                    }
                }
            }
        });
    }

    function renderTopDoctorsTable(doctors) {
        const tbody = $('#top-doctors-body');
        if (!tbody.length) return;
        
        tbody.empty();
        if (doctors.length === 0) {
            tbody.append('<tr><td colspan="3" class="text-center text-muted">No consultation logs found.</td></tr>');
            return;
        }

        doctors.forEach((doc, idx) => {
            const rank = idx + 1;
            tbody.append(`
                <tr>
                    <td><span class="badge bg-primary rounded-circle">${rank}</span></td>
                    <td class="fw-bold">${doc.doctor_name}</td>
                    <td class="text-center">${doc.appointment_count}</td>
                    <td class="text-end">₹${parseFloat(doc.total_revenue || 0).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                </tr>
            `);
        });
    }
});
