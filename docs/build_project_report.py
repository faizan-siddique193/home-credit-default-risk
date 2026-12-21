"""Run from repository root with Python and ReportLab installed."""
from pathlib import Path
import json
from statistics import median
from reportlab.pdfgen.canvas import Canvas
from reportlab.lib.utils import ImageReader

root = "https://github.com/faizan-siddique193/home-credit-default-risk"
c = Canvas("docs/CreditLens_Project.pdf", pagesize=(595, 842), invariant=1)
evidence = Path("docs/evidence/module-4/review")
site = "https://52-63-176-69.sslip.io"
observations = [json.loads(f.read_text()) for f in sorted(evidence.glob("score-*.json"))]
assert len(observations) == 3 and all(o["origin"] == site and o["history_and_logout"] for o in observations)
times = [o["request_seconds"] for o in observations]
startup = next(row for row in (evidence/"deployment.txt").read_text().splitlines() if row.startswith("Healthy ")).split()[3]
c.setTitle("CreditLens | DevOps project evidence")
c.setAuthor("Faizan Siddique")
ink, teal, muted = "#12334B", "#006E69", "#405A6A"


def line(y, s, size=11, x=42, font="Helvetica", color=ink):
    assert c.stringWidth(s, font, size) <= 555-x, s
    c.setFont(font, size)
    c.setFillColor(color)
    c.drawString(x, 842-y, s)


def para(y, s):
    row = ""
    for word in s.split():
        if c.stringWidth((row + " " + word).strip(), "Helvetica", 11) > 506:
            line(y, row)
            y += 16
            row = ""
        row = (row + " " + word).strip()
    line(y, row)
    return y+16


def start(n, title):
    if n > 1:
        c.showPage()
    c.setFillColor(teal)
    c.rect(0, 832, 595, 10, fill=1, stroke=0)
    line(48, "CREDITLENS    /    FAIZAN SIDDIQUE", 11, font="Helvetica-Bold", color=teal)
    line(48, f"MODULE 0{n}    /    05", 10, 461, "Helvetica-Bold", teal)
    line(91, title, 23, font="Helvetica-Bold")
    c.setStrokeColor("#C4D9DC")
    c.line(42, 63, 553, 63)
    line(804, "Live demo    " + site + "/score", 10, color=teal)
    c.linkURL(site + "/score", (42, 33, 355, 51), relative=0)
    line(804, "0%d" % n, 11, 532, color=teal)


def link(y, title, path):
    line(y, title + "   >", 11, font="Helvetica-Bold", color=teal)
    c.linkURL(path if path.startswith("https://") else root + path, (42, 838-y, 545, 855-y), relative=0)


def shot(y, height, file, label):
    img = ImageReader(str(Path("docs/evidence") / file))
    c.drawImage(img, 42, 842-y-height, 510, height, preserveAspectRatio=True)
    c.linkURL(root + "/blob/main/docs/evidence/" + file, (42, 842-y-height, 552, 842-y), relative=0)
    line(y+height+15, label, 10, color=muted)


start(1, "Research and independent CI")
link(118, root, "")
para(150, "We extend Yang et al. (2025) with a fixed split, calibration checks and a missing-score test. On 61,503 held-out applications, dropping three scores cut average precision from 0.2512 to 0.1840. The short form reached 0.1752.")
para(219, "The 166 MB source matched the saved SHA-256. The 1,000-row teaching sample contains six repeated credit-band and outcome combinations, including 81 positive labels. Raw records remain private.")
shot(278, 169, "module-1/50629720071.png", "01   PHP syntax, Composer and PHPUnit. GitHub Actions run 50629720071.")
shot(481, 169, "module-1/50629898920.png", "02   Next.js lint, type check, unit tests and build. GitHub Actions run 50629898920.")
para(692, "Each intentional failure triggered only its own workflow. Both test changes were reverted.")
link(722, "Download the reduced teaching sample", "/blob/main/dataset/sample.csv")
link(744, "Inspect isolation logs and branch history", "/tree/main/docs/evidence/module-1")
link(766, "Read the baseline study", "https://arxiv.org/abs/2505.20815")

start(2, "Two containers, one scoring path")
para(131, "Release v1.1.1 was built from 5264199. Docker Compose starts both services on a private bridge. Host ports bind to loopback for local use.")
for i, label in enumerate(["Browser    /    localhost:3000", "Next.js    /    same-origin API proxy", "Apache and PHP    /    backend:80", "Python worker and models    /    protected records volume"]):
    y = 195+i*56
    c.setFillColor("#E7F3F2")
    c.roundRect(42, 842-y-34, 510, 34, 5, fill=1, stroke=0)
    line(y+22, label, 12, 60, "Helvetica-Bold", teal)
    if i < 3:
        c.setStrokeColor(teal)
        c.line(74, 842-y-34, 74, 842-y-56)
line(464, "Run locally with Linux containers", 15, font="Helvetica-Bold")
for i, command in enumerate(["cp .env.example .env  # only if .env is absent", "docker compose up -d --build", "docker compose ps", "curl http://localhost:3000/api/health"]):
    line(497+20*i, command, 11, font="Courier")
para(602, "PHP validates requests, starts Python inference and persists account records. The frontend never needs a public model endpoint. Dockerfile-specific allowlists limit each build context.")
link(690, "Inspect Compose service status", "/blob/main/docs/evidence/module-4/review/deployment.txt")
link(722, "Check v1.1.1 digests", "/blob/main/docs/evidence/module-4/review/verified-digests.txt")
link(754, "Inspect the release and image checks", "/actions/runs/50755911989")

start(3, "Integration and deployment blocking")
para(130, "The Compose gate checks CORS, invalid input, registration, login, cookie persistence, prediction, list and detail views, cross-account access and logout. A synthetic browser test exercised both model variants.")
shot(195, 235, "module-4/review/results.png", "03   Standard and thin-file results from the synthetic browser flow.")
para(490, "The form moves focus to the results after scoring. The browser test also checks password visibility, form width on a 375-pixel screen, history details and rejection of a signed-out request.")
para(575, "In the negative control, an intentional failed assertion blocked publication. After the assertion was removed, integration passed and Pages deployed. Publishing versioned images requires a passing integration run on the release tag.")
link(681, "Inspect failed gate and skipped deployment", "/actions/runs/50636531643")
link(713, "Inspect the green recovery run", "/actions/runs/50636573501")
link(745, "See desktop, mobile and protected history captures", "/tree/main/docs/evidence/module-4/review")

start(4, "Public HTTPS on Sydney EC2")
link(124, site + "/score", site + "/score")
para(158, "Elastic IP 52.63.176.69 is attached to a t3.small in ap-southeast-2c. Ubuntu 24.04.5 uses 32 GiB of encrypted gp3 storage. SSH is limited to one administrator /32. Caddy publishes ports 80 and 443.")
shot(220, 253, "module-4/review/public-ui.png", "04   Chrome on the public scoring page. The header records the observed URL.")
para(520, f"Compose reached HTTPS health in {startup} seconds after startup, excluding image pulls. Three external synthetic predictions took {min(times):.3f} to {max(times):.3f} seconds (median {median(times):.3f}). Each returned 4.93%. These sequential measurements include network time.")
para(604, "The six-hour timer is disabled. Docker starts on boot and restarts services unless manually stopped. DNS, EC2 availability and AWS plan coverage remain dependencies.")
link(685, "Verify the PHP health response", site + "/api/health")
link(717, "Inspect redacted inbound rules", "/blob/main/docs/evidence/module-4/review/inbound.png")
link(749, "Inspect TLS, CPU, memory and image evidence", "/tree/main/docs/evidence/module-4/review")

start(5, "Configuration and reproducibility")
para(136, "On a Linux runner, Ansible Core 2.19.15 and community.docker 4.8.1 identified all three running containers. A guarded install used apt or apk. Only the frontend needed curl. Its normal process remained unprivileged.")
line(225, "Container verification", 15, font="Helvetica-Bold")
for i, cols in enumerate([("Service", "curl", "Changes, pass 1", "Changes, pass 2"),
                          ("PHP", "7.88.1", "0", "0"), ("Next.js", "8.24.0", "1", "0"),
                          ("Caddy", "8.23.0", "0", "0")]):
    y = 260+i*33
    c.setFillColor(ink if i==0 else ("#E6F4F0" if i%2 else "#F2F6F9"))
    c.rect(42,842-y-10,510,32,fill=1,stroke=0)
    for x, value in zip([55,164,253,407],cols):
        line(y,value,10,x,"Helvetica-Bold" if not i else "Helvetica", "#ffffff" if not i else ink)
para(407, "The second run had no failures or unreachable hosts. Container IDs matched before and after both passes. Reapply after recreating containers.")
link(465, "Inspect the original terminal output", "/tree/main/docs/evidence/module-5/proxy")
link(493, "Inspect the three-container workflow", "/actions/runs/50666528743")
line(531, "Journal manuscript", 16, font="Helvetica-Bold")
para(570, "Faizan Siddique examines external score removal, calibration, threshold sensitivity and subgroup differences. It includes the architecture and reproduction commands. The target venue is IEEE Transactions on Computational Social Systems. The paper includes EC2 measurements. The named PDF was compiled in CI. Hosted Overleaf verification remains pending.")
link(683, "Read the compiled manuscript", "/blob/main/paper/Journal_Manuscript.pdf")
link(717, "Inspect the LaTeX build", "/actions/runs/50759990224")
link(751, "Open the full audit", "/blob/main/docs/Capstone-Audit.md")
c.save()
