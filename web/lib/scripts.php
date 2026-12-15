
<h4>Onlogin Script</h4>
<button class="btn btn-primary btn-sm mb-2" onclick="copyScript('loginScriptContent')">
    <i class="fas fa-copy me-1"></i>Copy Login Script
</button>
<pre id="loginScriptContent" class="border">
### --- USER LOGIN SCRIPT FOR MIKROTIK OS7 --- ###

### Telegram Settings
:local iTBotToken "8367809648:AAEuhhxjS0_U53E5reSIX-s-nEiCrA1JOuU"
:local iTGrChatID "-4916284593"
:local isTelegram 1

### Hotspot Folder
:local HSFilePath "flash/hotspot"

### Reward Settings
:local rewardPoints 0
:local minpts 10
:local minptsAmt 5
:local minptsVal "1440m"

# --- Helper ---
:local eReplaceChr do={
    :local iRet ""
    :for i from=0 to=([:len $1]-1) do={
        :local x [:pick $1 $i]
        :if ($x = $2) do={ :set x $3 }
        :set iRet ($iRet . $x)
    }
    :return $iRet
}

# --- Vars ---
:local uId [/ip hotspot user find where name=$user]
:local curComment [/ip hotspot user get $uId comment]
:local uUptime [/ip hotspot user get $uId uptime]
:local curMac $"mac-address"
:local curIp $address
:local curCookieIds [/ip hotspot cookie find where user=$user]

# --- Detect Re-login ---
:if ([:find $curComment "USED"] != nil && $uUptime > 0) do={

    # check scheduler
    :local schId [/system scheduler find name=$user]
    :if ([:len $schId] = 0) do={
        :log warning "($user) Re-login but scheduler missing ? deny access"
        /ip hotspot active remove [find user=$user address=$curIp]
    } else={

        # --- Cookie/MAC verification ---
        :local cookieOk false
        :local macOk false

        :local cookieArr [:toarray $curCookieIds]
        :foreach ci in=$cookieArr do={
            :if ($cookieOk != true) do={
                :if ($ci != "") do={
                    :local cookieMac ""
                    :do {
                        :set cookieMac [/ip hotspot cookie get $ci mac-address]
                    } on-error={
                        :set cookieMac ""
                    }
                    :if ($cookieMac = $curMac) do={
                        :set cookieOk true
                    }
                }
            }
        }

        :local uMac [/ip hotspot user get $uId mac-address]
        :if ($uMac = $curMac) do={ :set macOk true }

        :if ($cookieOk = true || $macOk = true) do={
            :log warning "($user) Re-login ? same device, continue internet (skip sales/reward/telegram)"
        } else={
            :log warning "($user) Re-login from DIFFERENT device ? deny access"
            /ip hotspot active remove [find user=$user address=$curIp]
        }
    }

} else={

    # --- FIRST LOGIN FLOW (only runs if NOT re-login) ---
    :log info "($user) First login ? processing sales, reward, telegram, expiry"

    # parse comment (profile|amount|duration|validity)
    :local parseComment [$eReplaceChr $curComment "|" ","]
    :local cArr [:toarray $parseComment]
    :local userProfileName ($cArr->0)
    :local iSalesAmt [:tonum ($cArr->1)]
    :local iUserTime ($cArr->2)
    :local iValidity ($cArr->3)

    :set iUserTime [$eReplaceChr $iUserTime "H" "h"]
    :set iUserTime [$eReplaceChr $iUserTime "D" "d"]
    :set iUserTime [$eReplaceChr $iUserTime "M" "m"]

    :set iValidity [$eReplaceChr $iValidity "H" "h"]
    :set iValidity [$eReplaceChr $iValidity "D" "d"]
    :set iValidity [$eReplaceChr $iValidity "M" "m"]

    # set user limit-uptime
    /ip hotspot user set $uId limit-uptime=$iUserTime mac-address=$curMac

    # expiry scheduler
    :local ievent "/ip hotspot active remove [find user=$user];\
                   /ip hotspot cookie remove [find user=$user];\
                   /ip hotspot user remove [find name=$user];\
                   /system scheduler remove [find name=$user];\
                   :log warning \"($user) voucher expired\""
    :local iUsrExist [/system scheduler find name=$user]
    :if ([:len $iUsrExist] = 0) do={
        /system scheduler add name=$user interval=$iValidity on-event="$ievent"
    } else={
        /system scheduler set $iUsrExist interval=$iValidity on-event="$ievent"
    }

    # --- Sales tracking ---
    :local todayVal 0
    :local monthVal 0
    :if ([:len [/system script find name="todayincome"]] = 0) do={ /system script add name="todayincome" source="0" }
    :set todayVal [:tonum [/system script get [find name="todayincome"] source]]
    :if ([:len [/system script find name="monthlyincome"]] = 0) do={ /system script add name="monthlyincome" source="0" }
    :set monthVal [:tonum [/system script get [find name="monthlyincome"] source]]
    :local newToday ($todayVal + $iSalesAmt)
    :local newMonth ($monthVal + $iSalesAmt)
    /system script set [find name="todayincome"] source="$newToday"
    /system script set [find name="monthlyincome"] source="$newMonth"

    :log info "($user) Sales updated Today=$newToday Month=$newMonth"

    #### Reward Points ####
    :if ($rewardPoints = 1) do={
        :local fn "$HSFilePath/data/$iFNameMac_RP"
        :local minreqpts ($minpts * $minptsAmt)

        :if ([:len [/file find name="$fn.txt"]] = 0) do={
            /file print file="$fn"
            :delay 1s
            /file set [find name~"$fn.txt"] contents="0,empty"
        }

        :local filecontent [/file get "$fn.txt" contents]
        :local pnt2rv [:pick $filecontent 0 [:find $filecontent ","]]
        :local pnt2rv2 [:tonum $pnt2rv]
        :local accumpnts ($pnt2rv2 + $iSalesAmt)

        :if ($accumpnts >= $minreqpts) do={
            :local rvNum ([:tonum [:pick [/system resource get uptime] 0 3]] + [:tonum [:pick [/system resource get free-memory] 0 3]])
            :local rv ("RV$rvNum")
            /ip hotspot user add server=all name=$rv password="" limit-uptime=$minptsVal disabled=no profile=$userProfileName
            :delay 1s
            :local balpntstr ($accumpnts - $minreqpts)
            /file set "$fn.txt" contents="$balpntstr,$rv,$minpts,$minptsAmt"
            :log warning "Reward Voucher Generated: $rv for $user (Remaining Points=$balpntstr)"
        } else={
            /file set "$fn.txt" contents="$accumpnts,empty,$minpts,$minptsAmt"
        }
    }

    ### --- Telegram Notification --- 
    :if ($isTelegram=1) do={

        # --- Get required values ---
        :local liupt [/ip hotspot user get $user limit-uptime]
        :local upt [/ip hotspot user get $user uptime]
        :local iTimeLef ($liupt - $upt)

        :local iMac $"mac-address" 
        :local iDateBeg [/system clock get date]
        :local iTimeBeg [/system clock get time]

        :local leaseId [/ip dhcp-server lease find where mac-address=$iMac]
        :local iDevName ""
        :if ($leaseId != "") do={ 
            :set iDevName [/ip dhcp-server lease get $leaseId host-name] 
        }

        :local iValidUntil [/system scheduler get [find name=$user] next-run]

        # --- Profile specific sales tracking ---
        :local profTodayName ("today-" . $userProfileName)
        :local profMonthName ("month-" . $userProfileName)

        :if ([:len [/system script find name=$profTodayName]] = 0) do={ 
            /system script add name=$profTodayName source="0" 
        }
        :if ([:len [/system script find name=$profMonthName]] = 0) do={ 
            /system script add name=$profMonthName source="0" 
        }

        :local profTodayVal [:tonum [/system script get [find name=$profTodayName] source]]
        :local profMonthVal [:tonum [/system script get [find name=$profMonthName] source]]

        :local newProfToday ($profTodayVal + $iSalesAmt)
        :local newProfMonth ($profMonthVal + $iSalesAmt)

        /system script set [find name=$profTodayName] source="$newProfToday"
        /system script set [find name=$profMonthName] source="$newProfMonth"

        # --- Telegram Message ---
        :local iMessage ("<<====New-Sales====>>%0A".\
            "Profile: $userProfileName%0A".\
            "Date: $iDateBeg $iTimeBeg%0A".\
            "Device: $iDevName%0A".\
            "Voucher: $user%0A".\
            "IP: $address%0A".\
            "MAC: $iMac%0A%0A".\
            "Amount: Php $iSalesAmt.00%0A".\
            "Total Time: $liupt%0A".\
            "Consumed: $upt%0A".\
            "Time Left: $iTimeLef%0A".\
            "Valid Until: $iValidUntil%0A".\
            "Today: ?$newProfToday.00%0A".\
            "Month: ?$newProfMonth.00%0A".\
            "<<=================>>")

        :local iMessage [$eReplaceChr $iMessage " " "%20"]
        /tool fetch url="https://api.telegram.org/bot$iTBotToken/sendMessage?chat_id=$iTGrChatID&text=$iMessage" keep-result=no
    }
}

:log info "Login script executed for $user"
</pre>
<hr>
<h4>Onlogout Script</h4>
<button class="btn btn-primary btn-sm mb-2" onclick="copyScript('logoutScriptContent')">
    <i class="fas fa-copy me-1"></i>Copy Logout Script
</button>
<pre id="logoutScriptContent" class="border">
### --- USER LOGOUT SCRIPT FOR MIKROTIK OS7 --- ###

:local liupt 0
:local upt 0

# --- Safe get of uptime ---
:do {
    :set liupt [/ip hotspot user get $user limit-uptime]
    :set upt [/ip hotspot user get $user uptime]
} on-error={
    :set liupt 0
    :set upt 0
}

:local tmelft ($liupt - $upt)

# --- Check logout cause ---
:if (($cause="session timeout") or ($cause="traffic limit reached") or ($tmelft < 1)) do={

    # --- Set scheduler to expire very soon ---
    :do {
        /system scheduler set [find name=$user] interval=5s
    } on-error={}

    # --- Remove user-related temp files (safe check) ---
    :foreach i in=[/file find] do={
        :local cont ""
        :do { :set cont [/file get $i contents] } on-error={ :set cont "" }
        :if ($cont~"^$user") do={
            /file remove $i
        }
    }

    # --- Remove cookies (only when fully consumed) ---
    :local curCookieIds [/ip hotspot cookie find where user=$user]
    :foreach ci in=$curCookieIds do={
        /ip hotspot cookie remove $ci
    }

    :log warning "($user) TIME FULLY CONSUMED ? cookie removed, will require fresh login"

} else={

    # --- Manual logout / user-request ---
    :log warning "($user) MANUAL LOGOUT ? cookie kept (will auto-login if within validity)"
}

# --- Clear scheduler comment safely ---
:do {
    /system scheduler set [find name=$user] comment=""
} on-error={}

</pre>
<hr>
<h6>Onetime only Setup script (paste in Terminal)</h6>
<button class="btn btn-primary btn-sm mb-2" onclick="copyScript('setupScriptContent')">
    <i class="fas fa-copy me-1"></i>Copy Setup Script
</button>
<pre id="setupScriptContent" class="border">
/system scheduler add interval=1d name="Reset Daily Income" on-event="/system script set source=\"0\" todayincome " policy=ftp,reboot,read,write,policy,test,password,sniff,sensitive,romon start-date=Sep/28/2021 start-time=00:00:00;
/system scheduler add interval=30d name="Reset Monthly Income" on-event="/system script set source=\"0\" monthlyincome " policy=ftp,reboot,read,write,policy,test,password,sniff,sensitive,romon start-date=Sep/28/2021 start-time=00:00:00;
/system script add dont-require-permissions=no name=todayincome owner=admin policy=ftp,reboot,read,write,policy,test,password,sniff,sensitive,romon source="0";
/system script add dont-require-permissions=no name= monthlyincome owner=admin policy=ftp,reboot,read,write,policy,test,password,sniff,sensitive,romon source="0";
</pre>
<hr>
```
