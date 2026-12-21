variable "region" {
  type = string
}

variable "account_id" {
  type = string
  validation {
    condition     = can(regex("^[0-9]{12}$", var.account_id))
    error_message = "Supply the intended 12-digit AWS account ID."
  }
}

variable "admin_cidr" {
  type = string
  validation {
    condition     = can(cidrnetmask(var.admin_cidr)) && endswith(var.admin_cidr, "/32") && var.admin_cidr != "0.0.0.0/32"
    error_message = "Use only the administrator's public IPv4 address with a /32 prefix."
  }
}

variable "public_key" {
  type = string
  validation {
    condition     = can(regex("^ssh-(ed25519|rsa) [A-Za-z0-9+/=]+( [^\\r\\n]+)?$", trimspace(var.public_key)))
    error_message = "Supply an OpenSSH public key only."
  }
}

variable "instance_type" {
  type    = string
  default = "t3.medium"
  validation {
    condition     = contains(["t3.medium", "t3.small"], var.instance_type)
    error_message = "Choose a lab-sized T3 instance."
  }
}

data "aws_ssm_parameter" "ubuntu" {
  name = "/aws/service/canonical/ubuntu/server/24.04/stable/current/amd64/hvm/ebs-gp3/ami-id"
}

resource "aws_vpc" "app" {
  cidr_block           = "10.42.0.0/16"
  enable_dns_hostnames = true
  tags                 = { Name = "creditlens" }
}

resource "aws_subnet" "public" {
  vpc_id     = aws_vpc.app.id
  cidr_block = "10.42.1.0/24"
  tags       = { Name = "creditlens-public" }
}

resource "aws_internet_gateway" "app" {
  vpc_id = aws_vpc.app.id
}

resource "aws_route_table" "public" {
  vpc_id = aws_vpc.app.id
  route {
    cidr_block = "0.0.0.0/0"
    gateway_id = aws_internet_gateway.app.id
  }
}

resource "aws_route_table_association" "public" {
  subnet_id      = aws_subnet.public.id
  route_table_id = aws_route_table.public.id
}

resource "aws_security_group" "app" {
  name_prefix = "creditlens-"
  description = "Public HTTPS, ACME and restricted administrator SSH"
  vpc_id      = aws_vpc.app.id
}

locals {
  ports = { ssh = 22, http = 80, https = 443 }
}

resource "aws_vpc_security_group_ingress_rule" "app" {
  for_each          = local.ports
  security_group_id = aws_security_group.app.id
  ip_protocol       = "tcp"
  from_port         = each.value
  to_port           = each.value
  cidr_ipv4         = each.key == "ssh" ? var.admin_cidr : "0.0.0.0/0"
}

resource "aws_vpc_security_group_egress_rule" "downloads" {
  for_each          = toset(["80", "443"])
  security_group_id = aws_security_group.app.id
  ip_protocol       = "tcp"
  from_port         = tonumber(each.key)
  to_port           = tonumber(each.key)
  cidr_ipv4         = "0.0.0.0/0"
}

resource "aws_key_pair" "admin" {
  key_name_prefix = "creditlens-"
  public_key      = trimspace(var.public_key)
}

resource "aws_instance" "app" {
  ami                                  = data.aws_ssm_parameter.ubuntu.value
  instance_type                        = var.instance_type
  subnet_id                            = aws_subnet.public.id
  key_name                             = aws_key_pair.admin.key_name
  vpc_security_group_ids               = [aws_security_group.app.id]
  associate_public_ip_address          = true
  instance_initiated_shutdown_behavior = "stop"
  credit_specification {
    cpu_credits = "standard"
  }
  user_data = file("${path.module}/bootstrap.sh")
  metadata_options {
    http_tokens                 = "required"
    http_put_response_hop_limit = 1
  }
  root_block_device {
    volume_type           = "gp3"
    volume_size           = 32
    encrypted             = true
    delete_on_termination = true
  }
  # Preserve the records volume when the upstream latest AMI changes.
  lifecycle {
    ignore_changes = [ami]
  }
  tags       = { Name = "creditlens-demo" }
  depends_on = [aws_route_table_association.public, aws_vpc_security_group_egress_rule.downloads]
}

variable "stable_ip" {
  description = "Keep one Elastic IPv4 address across stops and starts."
  type        = bool
  default     = false
}

resource "aws_eip" "site" {
  count    = var.stable_ip ? 1 : 0
  domain   = "vpc"
  instance = aws_instance.app.id
  tags     = { Name = "creditlens-https" }
}

output "public_ip" {
  value = var.stable_ip ? aws_eip.site[0].public_ip : aws_instance.app.public_ip
}
output "instance_id" {
  value = aws_instance.app.id
}
output "security_group_id" {
  value = aws_security_group.app.id
}
