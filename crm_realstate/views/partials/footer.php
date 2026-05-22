    </div> <!-- end content-wrapper -->
    </main>

    <script>
        $(document).ready(function() {
            $('.select2').select2({
                width: '100%',
                placeholder: 'Select an option'
            });
        });
        
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }

        // Live Timer Functionality
        function updateTimers() {
            const timers = document.querySelectorAll('.lead-timer');
            timers.forEach(timer => {
                const createdAt = new Date(timer.getAttribute('data-created-at')).getTime();
                const updatedAt = new Date(timer.getAttribute('data-updated-at')).getTime();
                const status = timer.getAttribute('data-status');
                
                let now = new Date().getTime();
                let isStopped = false;

                // Stop timer if status is Closed or Lost
                if (status === 'Closed' || status === 'Lost') {
                    now = updatedAt;
                    isStopped = true;
                }

                const diff = now - createdAt;

                if (diff < 0) {
                    timer.innerHTML = "Just now";
                    return;
                }

                const days = Math.floor(diff / (1000 * 60 * 60 * 24));
                const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((diff % (1000 * 60)) / 1000);

                let timeStr = "";
                if (days > 0) timeStr += days + "d ";
                if (hours > 0 || days > 0) timeStr += hours + "h ";
                timeStr += minutes + "m " + seconds + "s";

                if (isStopped) {
                    timer.innerHTML = '<i class="fas fa-stop-circle me-1"></i>' + timeStr + ' (Fixed)';
                    timer.classList.remove('text-success', 'text-warning', 'text-danger');
                    timer.classList.add('text-muted');
                } else {
                    timer.innerHTML = '<i class="fas fa-clock me-1"></i>' + timeStr;
                    
                    // Color coding based on age
                    if (days > 0) {
                        timer.classList.add('text-danger');
                    } else if (hours >= 2) {
                        timer.classList.add('text-warning');
                    } else {
                        timer.classList.add('text-success');
                    }
                }
            });
        }

        if (document.querySelectorAll('.lead-timer').length > 0) {
            setInterval(updateTimers, 1000);
            updateTimers(); // Run once immediately
        }
    </script>
</body>
</html>