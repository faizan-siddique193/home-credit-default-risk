"""Run from repository root with Python and ReportLab installed."""
from pathlib import Path
from textwrap import wrap
from reportlab.pdfgen.canvas import Canvas
from reportlab.lib.utils import ImageReader

root = "https://github.com/faizan-siddique193/home-credit-default-risk"
c = Canvas("docs/CreditLens_Project.pdf", pagesize=(595, 842), invariant=1)
c.setTitle("CreditLens | DevOps project evidence")
c.setAuthor("CreditLens")
ink, teal, muted = "#12334B", "#006E69", "#405A6A"


def line(y, s, size=11, x=42, font="Helvetica", color=ink):
    assert c.stringWidth(s, font, size) <= 555-x, s
    c.setFont(font, size)
    c.setFillColor(color)
    c.drawString(x, 842-y, s)


def para(y, s):
    for row in wrap(s, 91):
        line(y, row)
        y += 16
    return y


def start(n, title):
    if n > 1:
        c.showPage()
    c.setFillColor(teal)
    c.rect(0, 832, 595, 10, fill=1, stroke=0)
    line(48, "CREDITLENS    /    DEVOPS CAPSTONE                                      MODULE 0%d     /     05" % n, 11, font="Helvetica-Bold", color=teal)
    line(91, title, 23, font="Helvetica-Bold")
    line(804, "Home Credit Default Risk     /     Evidence and reproduction guide", 10, color=muted)
    line(804, "0%d" % n, 11, 532, color=teal)


def link(y, title, path):
    line(y, title + "   >", 11, font="Helvetica-Bold", color=teal)
    c.linkURL(root + path, (42, 838-y, 545, 855-y), relative=0)


def shot(y, height, file, label):
    img = ImageReader(str(Path("docs/evidence") / file))
    c.drawImage(img, 42, 842-y-height, 510, height, preserveAspectRatio=True)
    c.linkURL(root + "/blob/main/docs/evidence/" + file, (42, 842-y-height, 552, 842-y), relative=0)
    line(y+height+15, label, 10, color=muted)


start(1, "Research and independent CI")
link(118, root, "")
para(150, "How much predictive signal survives when external scores are missing? On the saved 61,503-row holdout, removing three scores reduced average precision from 0.2512 to 0.1840. The standard short form reached 0.1752. The interface is for synthetic research demonstrations only.")
para(227, "The repository provides a 122-column dictionary, aggregate counts and local sampling code. The original Kaggle tables and a shareable applicant sample remain outstanding.")
shot(278, 169, "module-1/50629720071.png", "01   PHP syntax, Composer and PHPUnit. GitHub Actions run 50629720071.")
shot(481, 169, "module-1/50629898920.png", "02   Next.js lint, type check, unit tests and build. GitHub Actions run 50629898920.")
para(700, "Deliberate single-tier failures triggered only the corresponding workflow. Both test changes were reverted. The linked run history includes each failure and recovery.")
link(760, "Inspect isolation logs and branch history", "/tree/main/docs/evidence/module-1")

start(2, "Two containers, one scoring path")
para(131, "Release v1.1.0 was built from 853e32be073d5a914964da474c76689b74423e7d. Docker Compose starts both services on a private bridge. Host ports bind to loopback for local use.")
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
link(690, "Inspect Compose service status", "/blob/main/docs/evidence/module-3/compose-status.txt")
link(722, "Check v1.1.0 digests", "/blob/main/docs/evidence/module-4/v1.1.0/digests.txt")
link(754, "Inspect the release and image checks", "/actions/runs/50640280860")

start(3, "Integration and deployment blocking")
para(130, "The Compose gate checks CORS, invalid input, registration, login, cookie persistence, prediction, list and detail views, cross-account access and logout. A synthetic browser test exercised both model variants.")
shot(189, 230, "module-3/applicant-comparison.png", "03   Browser comparison with the synthetic form. Values depend on the submitted fields.")
shot(454, 169, "module-3/50636573501.png", "04   Successful integration run after removing the deliberate assertion.")
para(676, "The deliberate E2E failure skipped Pages publication. Both Pages and image publication depend on integration. Version tags alone enable GHCR publication.")
link(735, "Inspect failed gate and skipped deployment", "/actions/runs/50636531643")
link(765, "Review history, details and sign-out screenshots", "/tree/main/docs/evidence/module-3")

start(4, "Infrastructure ready for live validation")
line(139, "AWS DEPLOYMENT DEFERRED", 13, font="Helvetica-Bold", color=teal)
para(170, "The Terraform configuration targets Ubuntu 24.04 on a t3.medium with a 32 GiB encrypted gp3 disk. Mock plans test network restrictions and instance metadata controls. These are proposed settings.")
for i, (port, source) in enumerate([("22", "SSH from one administrator IPv4 /32"), ("80 and 443", "Public redirect and TLS through Caddy"), ("3000 and backend", "Internal Compose network only")]):
    line(268+i*36, port, 12, font="Helvetica-Bold")
    line(268+i*36, source, 11, x=195)
line(405, "What the Linux runner verified", 16, font="Helvetica-Bold")
para(443, "Both v1.1.0 images matched their expected digests. Caddy used a local certificate authority. The client verified an HTTP redirect, secure session, prediction, protected history and logout. One request returned 0.04930 in 2.298 seconds.")
line(559, "Evidence still needed on AWS", 16, font="Helvetica-Bold")
para(598, "Record the actual instance and security group, public hostname, browser and API checks, scoring demonstration and runtime measurements. The local test cannot establish public reachability or cloud latency.")
link(714, "Review Terraform and deployment instructions", "/blob/main/docs/Module-4-EC2.md")
link(747, "Inspect the HTTPS rehearsal", "/actions/runs/50647921886")

start(5, "Configuration and reproducibility")
para(136, "Ansible Core 2.19.15 and community.docker 4.8.1 ran against both application containers. The playbook selects apt or apk and verifies the executable. Only management commands require elevated container access.")
line(229, "Verified curl versions", 16, font="Helvetica-Bold")
line(272, "Debian backend      7.88.1     Already installed", 11, font="Courier")
line(297, "Alpine frontend     8.24.0     Installed on first pass", 11, font="Courier")
line(354, "Second pass", 16, font="Helvetica-Bold")
for i, row in enumerate(Path("docs/evidence/module-5/run-2.txt").read_text().splitlines()[-2:]):
    line(392+i*23, " ".join(row.split()[:6]), 10, font="Courier")
link(490, "Check the additional three-container TLS rehearsal", "/actions/runs/50666528743")
link(456, "Open both playbook transcripts", "/tree/main/docs/evidence/module-5")
line(531, "Journal manuscript", 16, font="Helvetica-Bold")
para(570, "The draft examines external score removal, calibration, threshold sensitivity and subgroup differences. It includes the architecture and reproduction commands. The provisional venue is IEEE Transactions on Computational Social Systems. Author details, an Overleaf build and live AWS measurements are pending.")
link(683, "Read the compiled manuscript", "/blob/main/paper/Journal_Manuscript.pdf")
link(717, "Inspect the LaTeX build", "/actions/runs/50649426680")
link(751, "Open the full audit", "/blob/main/docs/Capstone-Audit.md")
c.save()
