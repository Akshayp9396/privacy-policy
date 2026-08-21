@extends('layout')

@section('content')

{{-- Revocation Notification Alert --}}
@if(!empty($revocation_message))
    <div class="alert alert-{{ $revocation_message_type }} alert-dismissible fade in" style="margin-bottom: 20px;">
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">&times;</button>
        {{ $revocation_message }}
    </div>
@endif

<div class="row">
    <div class="col-sm-12">
        <section class="panel">
            <header class="panel-heading" style="display: flex; justify-content: space-between; align-items: center;">
                <span>PRIVACY CONSENT REVOCATIONS</span>
                <a href="admin-consent-logs.php" class="btn btn-sm btn-default" style="font-weight: 600;">
                    <i class="fa fa-list"></i> View Consent Audit Logs
                </a>
            </header>
            <div class="panel-body" style="padding: 25px;">

                <!-- Revoke Consent Action Form -->
                <form method="POST" action="">
                    <input type="hidden" name="action" value="revoke_consent">
                    <div class="row" style="display: flex; align-items: flex-end; padding-bottom: 15px; flex-wrap: wrap;">
                        <div class="col-md-8" style="position: relative;">
                            <span class="help-block" style="font-weight: 600; color: #555; font-size: 13px;">Revoke Consent by Mobile Number / Username</span>
                            <input type="text" id="revoke_target" name="revoke_target" class="form-control" placeholder="Enter Mobile Number, Username, or Consent ID (e.g. 8848563372)" required style="height: 38px;" autocomplete="off" oninput="fetchSuggestions(this.value)">
                            <div id="suggestions_box" class="list-group" style="display: none; position: absolute; left: 15px; right: 15px; z-index: 1000; max-height: 200px; overflow-y: auto; box-shadow: 0 4px 10px rgba(0,0,0,0.15); border-radius: 4px; border: 1px solid #ddd; background: #fff;"></div>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-danger" style="width: 160px; height: 38px; font-weight: bold;">
                                <i class="fa fa-ban"></i> Revoke Consent
                            </button>
                        </div>
                    </div>
                </form>
               

    

            </div>
        </section>
    </div>
</div>

<script>
var debounceTimer = null;

function fetchSuggestions(query) {
    var box = document.getElementById('suggestions_box');
    query = query.trim();

    if (query.length < 2) {
        box.style.display = 'none';
        box.innerHTML = '';
        return;
    }

    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(function() {
        fetch('admin-privacy-revocations.php?action=search_suggestions&query=' + encodeURIComponent(query))
            .then(function(response) {
                return response.json();
            })
            .then(function(data) {
                box.innerHTML = '';
                if (data && data.length > 0) {
                    data.forEach(function(item) {
                        var label = '';
                        var value = '';
                        
                        if (item.mobile && item.mobile !== '-') {
                            label = item.mobile;
                            value = item.mobile;
                        } else if (item.username && item.username !== '-') {
                            label = item.username;
                            value = item.username;
                        } else {
                            label = item.consent_id;
                            value = item.consent_id;
                        }

                        var a = document.createElement('a');
                        a.href = 'javascript:void(0);';
                        a.className = 'list-group-item list-group-item-action';
                        a.style.padding = '8px 12px';
                        a.style.fontSize = '13px';
                        a.style.color = '#333';
                        a.style.display = 'block';
                        a.style.textDecoration = 'none';
                        a.style.borderBottom = '1px solid #f0f0f0';
                        a.innerHTML = '<i class="fa fa-user-circle-o text-muted"></i> ' + escapeHtml(label);
                        a.onclick = function() {
                            document.getElementById('revoke_target').value = value;
                            box.style.display = 'none';
                        };
                        box.appendChild(a);
                    });
                    box.style.display = 'block';
                } else {
                    box.style.display = 'none';
                }
            })
            .catch(function(err) {
                console.error(err);
            });
    }, 200);
}

// Close suggestions box when clicking outside
document.addEventListener('click', function(e) {
    var box = document.getElementById('suggestions_box');
    var input = document.getElementById('revoke_target');
    if (e.target !== box && e.target !== input) {
        box.style.display = 'none';
    }
});

function escapeHtml(text) {
    if (!text) return "";
    return String(text)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

document.addEventListener("DOMContentLoaded", function() {
    // Auto-fade notifications after 4 seconds
    setTimeout(function() {
        var alerts = document.querySelectorAll('.alert-dismissible');
        alerts.forEach(function(alert) {
            alert.style.transition = "opacity 0.6s ease";
            alert.style.opacity = "0";
            setTimeout(function() {
                alert.style.display = "none";
            }, 600);
        });
    }, 4000);
});
</script>

@stop