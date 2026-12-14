# Infrastructure Assessment and Persistence Plan — 2026-12-13

**Status:** Historical read-only assessment (2026-12-13). **Update 2026-12-14: the root has since been migrated to the persistent `/dev/sda1` ext4 filesystem.** The tmpfs/blank-disk findings below describe the pre-migration state and are retained as history. A full reboot rehearsal and off-host backups remain outstanding. See [`handoff/CURRENT_STATE.md`](handoff/CURRENT_STATE.md).
**Scope:** Answers the owner's questions about the runtime type, physical storage, ephemerality, VMware persistence, and Windows access.
**Constraint:** MariaDB is kept; MySQL is not installed or substituted. Phase 1 interviews and Phase 2 implementation are paused.

> **Read this as history, not current state.** The persistence plan was executed later; the durable-host and backup requirements still apply.

---

## 1. Summary

| Question | Finding |
|---|---|
| Docker, LXC, or directly on the VM? | **Directly on the VMware VM.** It is not Docker and not LXC. However, the VM is booting the **Alpine live ISO** and running entirely in RAM. |
| Where are files stored? | `/home/project`, `/var/lib/mysql`, `.env`, and all installed packages/configs live in **tmpfs, i.e. RAM**. The only real devices are the read-only Alpine ISO (`/dev/sr0`, 68 MB) and a **blank 7 GiB virtual disk** (`/dev/sda`). |
| Is tmpfs temporary? | **Yes.** A VM reboot returns to the pristine live ISO. Packages, database data, project changes, and `.env` are lost. |
| How to make it persistent? | **Install Alpine onto the blank `/dev/sda`** with `setup-disk -m sys /dev/sda` (recommended), then optionally add a second VMware disk for backups. |
| Windows browser access | `http://192.168.184.131/` or `http://192.168.184.131:8080/` (VMware NAT network). If blocked, add a NAT port-forward. |

---

## 2. Evidence collected (read-only)

### 2.1 Not a container

| Check | Result |
|---|---|
| `/.dockerenv`, `/run/.containerenv` | absent |
| Docker socket `/run/docker.sock` | absent |
| PID 1 | `/sbin/init` (OpenRC), not a container init |
| Namespaces | `/proc/1/ns/*` are identical to `/proc/self/ns/*` (initial namespaces) |
| Capabilities / seccomp | `CapEff=000001ffffffffff`, `Seccomp: 0` |
| DMI | `VMware Virtual Platform` / `VMware, Inc.` |

Conclusion: the shell is the VM's own root session, not a Docker or LXC container.

### 2.2 The VM is running from the Alpine ISO, not from disk

| Check | Result |
|---|---|
| Kernel command line | `BOOT_IMAGE=/boot/vmlinuz-virt ... initrd=/boot/initramfs-virt` |
| `/media/cdrom` | `/dev/sr0`, ISO label `alpine-virt 3.25.0 x86_64`, 68 MB, read-only |
| `/dev/loop0` | `/.modloop` squashfs from the ISO |
| `/` | **tmpfs**, 1.2 GB, 1.0 GB used, **129 MB free** |
| `/dev/sda` | 7,516,192,768 bytes (7.0 GiB), **first kilobyte all zeros, no partition table, not mounted** |
| `/etc/fstab` | stock live entries for `/dev/cdrom` and `/dev/usbdisk` only |

This is Alpine's diskless/live mode: the OS is unpacked into RAM at boot. The virtual hard disk was never installed to or used.

### 2.3 Memory pressure

| Check | Result |
|---|---|
| RAM | 2.3 GB total |
| Used / shared | ~1.1 GB used, ~1.1 GB shared (the tmpfs root) |
| Available | **~78 MB** |
| Swap | **none** |

The tmpfs root is consuming about half of the VM's RAM. Moving the root to disk will free that memory, not just make it persistent.

---

## 3. Physical storage map

| Data | Path | Physical location today | Lost on reboot? |
|---|---|---|---|
| Project + local Git | `/home/project` (75.6 MB) | tmpfs → RAM | **Yes** (unless pushed/bundled off-VM) |
| `.env` (DB password, app config) | `/home/project/.env` | tmpfs → RAM | **Yes** |
| MariaDB data directory | `/var/lib/mysql` (156.4 MB) | tmpfs → RAM | **Yes** |
| MariaDB config | `/etc/my.cnf.d/zz-kabin.cnf` | tmpfs → RAM | **Yes** |
| Apache vhost | `/etc/apache2/conf.d/laravel-local.conf` | tmpfs → RAM | **Yes** |
| Packages (Apache/PHP/MariaDB/Composer) | `/usr`, `/root` | tmpfs → RAM | **Yes** |
| Alpine ISO | `/dev/sr0` → `/media/cdrom` | virtual CD, read-only | No (but it is only the installer) |
| Virtual hard disk | `/dev/sda` | VMware VMDK, **blank** | No, but holds nothing |
| Database logical size | `kabin_payroll` | inside `/var/lib/mysql` | **Yes** (0.3 MB of tables; 156 MB is InnoDB system files) |

The database is empty of business data; only the framework tables exist. Even so, the installed environment is not durable.

---

## 4. What happens on shutdown / reboot

A normal VM reboot:

1. discards the tmpfs root;
2. re-boots the Alpine ISO in live mode;
3. loses Apache, PHP 8.4, MariaDB, Composer, and all their configuration;
4. loses `/home/project`, including uncommitted work and `.env`;
5. loses the database.

A VMware snapshot can roll the VM back to a captured state, but it is **not** a persistence strategy. Without a disk installation, a reboot always returns to the live ISO.

> The earlier documents used the word "container recreation". The correct statement is **VM reboot**: there is no container to recreate.

---

## 5. Persistence options in the existing VMware environment

### Option A — Install Alpine to the blank 7 GiB virtual disk (recommended)

`setup-disk -m sys /dev/sda` migrates the running live system to disk, creates the BIOS bootloader (extlinux), and writes `/etc/fstab`. The disk is currently blank, so this destroys no existing data — but it is still a disk write and needs explicit approval.

- **Pros:** real persistence; frees ~1.1 GB of RAM; packages, configs, project, and database survive reboot.
- **Cons:** 7 GiB total; after OS + packages (~1.1 GB) and the project/DB (~230 MB) about 5.5 GB remain. No swap by default.
- **Risk:** if the migration fails, the live session is unaffected; the disk can be wiped and retried. Take a VMware snapshot and off-VM backups first.

### Option B — Add a second virtual disk for data/backups

In VMware, add a disk (e.g., 20–50 GB), format it ext4, mount it at `/srv/kabin-backups`, and keep database dumps there. This is a **supplement**, not a replacement for Option A: the OS would still be RAM-only.

### Option C — Export off-VM and rebuild after each boot (rescue only)

Dump the database, bundle Git, copy `.env`, and re-provision after every reboot. This is only a safety net until Option A is done.

### Option D — `lbu` (not applicable)

Alpine's local backup utility needs a writable boot medium. The current boot medium is the read-only ISO, and a database does not belong in an apkovl tarball. Not suitable here.

---

## 6. Recommended plan (not executed — awaiting approval)

### Step 0 — Take safety copies now (non-destructive)

From the VM:

```sh
cd /home/project
git bundle create /root/project-$(date +%F).bundle --all
mariadb-dump --socket=/run/mysqld/mysqld.sock -uroot \
  --single-transaction --routines --events kabin_payroll \
  > /root/kabin_payroll-$(date +%F).sql
cp /home/project/.env /root/env-$(date +%F).bak
chmod 600 /root/project-*.bundle /root/kabin_payroll-*.sql /root/env-*.bak
```

From Windows PowerShell (root SSH is enabled):

```powershell
scp root@192.168.184.131:/root/kabin_payroll-*.sql .
scp root@192.168.184.131:/root/project-*.bundle .
scp root@192.168.184.131:/root/env-*.bak .
```

Also take a VMware snapshot named `pre-persistence` before any disk change.

### Step 1 — Install the system to `/dev/sda` (requires approval)

```sh
setup-disk -m sys /dev/sda
```

- BIOS bootloader, ext4 root, `/etc/fstab` rewritten.
- Verify: `findmnt /`, `df -h /`, `cat /etc/fstab`.
- If migration fails: the live session still works; a fresh `setup-alpine` install to `/dev/sda` is the fallback, followed by re-provisioning and restoring the dump/bundle.

### Step 2 — Boot from disk

1. Power off the VM.
2. In VMware settings, **disconnect the Alpine ISO** from the virtual CD/DVD.
3. Set the hard disk first in the boot order (or leave CD disconnected).
4. Power on and confirm `findmnt /` shows the disk, not tmpfs.

### Step 3 — Re-enable services and verify

```sh
rc-update add mariadb default
rc-update add apache2 default
rc-service mariadb start
rc-service apache2 start
sh /home/project/scripts/dev-services status
sh /home/project/scripts/verify
curl -I http://127.0.0.1/
```

### Step 4 — Optional: second disk for backups

Add a disk in VMware, then:

```sh
mkfs.ext4 /dev/sdb
mkdir -p /srv/kabin-backups
echo '/dev/sdb /srv/kabin-backups ext4 defaults 0 2' >> /etc/fstab
mount -a
```

Keep a daily `mariadb-dump` (crond is already running) and test a restore.

### Step 5 — Optional: swap

With 2.3 GB RAM, a 1 GB swap file is a reasonable safety margin after the tmpfs root is gone:

```sh
fallocate -l 1G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
echo '/swapfile none swap sw 0 0' >> /etc/fstab
```

---

## 7. Accessing the site from Windows

The VM has `eth0 = 192.168.184.131/24`, gateway `192.168.184.2`, which matches VMware's NAT network. Apache listens on all interfaces on ports **80** and **8080**; there is no guest firewall (`iptables`/`nft` are not installed).

Try in the Windows browser:

- `http://192.168.184.131/`
- `http://192.168.184.131:8080/`

If neither opens:

1. In PowerShell: `Test-NetConnection 192.168.184.131 -Port 80`.
2. In VMware, check **VM Settings → Network Adapter**: use **NAT** (normal) or **Bridged**.
3. With NAT, add a port-forward in **Edit → Virtual Network Editor → VMnet8 → NAT Settings → Port Forwarding**:
   - Host port `8080` → guest `192.168.184.131:80`.
   - Then browse `http://localhost:8080` on Windows.
4. Windows Firewall usually permits outbound traffic to VMnet8; no rule is normally needed.

After the disk install, the guest IP may change via DHCP. Use a VMware DHCP reservation or the NAT port-forward above for a stable address.

---

## 8. Security notes

- MariaDB listens on **127.0.0.1:3306** only; it is not reachable from Windows.
- Apache listens on all interfaces; over NAT, exposure is limited to the host's virtual network. If the adapter is switched to bridged, ports 22/80/8080 become reachable from the LAN.
- SSH is enabled with `PermitRootLogin yes` and password authentication. Move to key-based auth, or keep the VM on NAT, before any shared network use.
- The OS root password and the MariaDB `root` account are separate. MariaDB root now uses `unix_socket`; the OS root password is still set and the one shared in chat should be rotated.
- `.env` is `640 root:apache` and Git-ignored; no password is stored in this document.
- No secret, dump, or key belongs in Git.

---

## 9. What this assessment did not do

- No package installation, disk write, reboot, or service change.
- No database change; MariaDB remains the runtime database.
- No MySQL installation or architecture change.
- No Phase 1 interviews and no Phase 2 implementation.

---

## 10. Decision requested

1. Approve **Option A** (`setup-disk -m sys /dev/sda`) or choose a different path.
2. Confirm that a VMware snapshot and the off-VM copies in Step 0 can be made first.
3. If the Windows browser cannot reach the VM, confirm the VM network mode (NAT/bridged) and whether a NAT port-forward is acceptable.
4. After persistence is in place, decide whether to continue Phase 0 verification (browser/accessibility, PHP-FPM/TLS) or proceed to Phase 1.
