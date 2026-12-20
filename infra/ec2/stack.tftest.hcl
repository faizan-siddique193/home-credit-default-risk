mock_provider "aws" {
  mock_data "aws_ssm_parameter" {
    defaults = { value = "ami-0123456789abcdef0" }
  }
}
variables {
  region     = "us-east-1"
  account_id = "123456789012"
  public_key = "ssh-ed25519 AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA demo"
  admin_cidr = "192.0.2.10/32"
}
run "network_and_storage" {
  command = plan
  assert {
    condition     = aws_instance.app.instance_initiated_shutdown_behavior == "stop" && aws_instance.app.credit_specification[0].cpu_credits == "standard" && strcontains(file("${path.module}/bootstrap.sh"), "OnBootSec=6h")
    error_message = "Keep the demo stop timer and standard CPU credit mode."
  }
  assert {
    condition = length(aws_vpc_security_group_ingress_rule.app) == 3 && alltrue([
      for name, rule in aws_vpc_security_group_ingress_rule.app :
      rule.ip_protocol == "tcp" && rule.from_port == rule.to_port &&
      (name == "ssh" ? (rule.from_port == 22 && rule.cidr_ipv4 == var.admin_cidr) : contains([80, 443], rule.from_port))
    ])
    error_message = "Unexpected inbound port or administrator range."
  }
  assert {
    condition     = aws_instance.app.root_block_device[0].encrypted && aws_instance.app.metadata_options[0].http_tokens == "required"
    error_message = "Require encrypted EBS and IMDSv2."
  }
}
run "reject_public_ssh" {
  command = plan
  variables { admin_cidr = "0.0.0.0/0" }
  expect_failures = [var.admin_cidr]
}
