<?php
return [
    'title'   => 'AWS Cloud Lab 2: Build a VPC with public and private subnets',
    'cat'     => 'aws',
    'date'    => '2026-11-06',
    'level'   => 'Intermediate',
    'time'    => '45 min lab',
    'image'   => '/images/blog/aws-vpc-public-private-subnets.svg',
    'summary' => 'Design a network in AWS the way companies do: web servers in a public subnet, databases in a private one, an internet gateway, a NAT gateway and the route tables that tie it together.',
    'body'    => <<<'HTML'
<p class="lead">The default VPC puts everything on the internet. Real applications keep databases and application servers in private subnets that cannot be reached from outside. If you understand routing from the CCNA labs, a VPC will feel familiar: subnets, route tables and gateways.</p>

<div class="table-wrap"><table>
  <tr><th>Part</th><th>CIDR / ID</th><th>Purpose</th></tr>
  <tr><td>VPC</td><td>10.0.0.0/16</td><td>The whole private network</td></tr>
  <tr><td>Public subnet</td><td>10.0.1.0/24 (ap-south-1a)</td><td>Web servers, NAT gateway</td></tr>
  <tr><td>Private subnet</td><td>10.0.2.0/24 (ap-south-1a)</td><td>App and database servers</td></tr>
  <tr><td>Internet gateway</td><td>igw-…</td><td>Internet access for the public subnet</td></tr>
  <tr><td>NAT gateway</td><td>nat-…</td><td>Outbound-only internet for the private subnet</td></tr>
</table></div>

<h2>Step 1: VPC and subnets</h2>
<p>We save every ID in a shell variable, so the following commands can use it.</p>
[[term title="AWS CLI - VPC and subnets"]]
$ VPC=$(aws ec2 create-vpc --cidr-block 10.0.0.0/16 --tag-specifications 'ResourceType=vpc,Tags=[{Key=Name,Value=office-vpc}]' --query Vpc.VpcId --output text)
$ aws ec2 modify-vpc-attribute --vpc-id $VPC --enable-dns-hostnames
$ PUB=$(aws ec2 create-subnet --vpc-id $VPC --cidr-block 10.0.1.0/24 --availability-zone ap-south-1a --query Subnet.SubnetId --output text)
$ PRIV=$(aws ec2 create-subnet --vpc-id $VPC --cidr-block 10.0.2.0/24 --availability-zone ap-south-1a --query Subnet.SubnetId --output text)
$ echo $VPC $PUB $PRIV
vpc-0c1d2e3f4a5b6c7d8 subnet-0a1b2c3d4e5f60001 subnet-0a1b2c3d4e5f60002
[[/term]]

<h2>Step 2: Internet gateway and the public route table</h2>
<p>A subnet is "public" only because its route table sends 0.0.0.0/0 to an internet gateway. That is the whole difference.</p>
[[term title="AWS CLI - public routing"]]
$ IGW=$(aws ec2 create-internet-gateway --query InternetGateway.InternetGatewayId --output text)
$ aws ec2 attach-internet-gateway --internet-gateway-id $IGW --vpc-id $VPC
$ RT_PUB=$(aws ec2 create-route-table --vpc-id $VPC --query RouteTable.RouteTableId --output text)
$ aws ec2 create-route --route-table-id $RT_PUB --destination-cidr-block 0.0.0.0/0 --gateway-id $IGW
{
    "Return": true
}
$ aws ec2 associate-route-table --route-table-id $RT_PUB --subnet-id $PUB
$ aws ec2 modify-subnet-attribute --subnet-id $PUB --map-public-ip-on-launch
[[/term]]

<h2>Step 3: NAT gateway for the private subnet</h2>
<p>Private servers still need to download updates. A NAT gateway in the public subnet lets them start connections outwards, while nothing on the internet can start a connection to them. This is the same idea as PAT on a Cisco router.</p>
[[term title="AWS CLI - NAT gateway"]]
$ EIP=$(aws ec2 allocate-address --domain vpc --query AllocationId --output text)
$ NAT=$(aws ec2 create-nat-gateway --subnet-id $PUB --allocation-id $EIP --query NatGateway.NatGatewayId --output text)
$ aws ec2 wait nat-gateway-available --nat-gateway-ids $NAT
$ RT_PRIV=$(aws ec2 create-route-table --vpc-id $VPC --query RouteTable.RouteTableId --output text)
$ aws ec2 create-route --route-table-id $RT_PRIV --destination-cidr-block 0.0.0.0/0 --nat-gateway-id $NAT
{
    "Return": true
}
$ aws ec2 associate-route-table --route-table-id $RT_PRIV --subnet-id $PRIV
[[/term]]

<h2>Verify the routes</h2>
[[term title="AWS CLI - route tables"]]
$ aws ec2 describe-route-tables --route-table-ids $RT_PUB $RT_PRIV --query "RouteTables[].Routes[]" --output table
-------------------------------------------------------------------------
|                          DescribeRouteTables                          |
+----------------------+-------------------------+----------+-----------+
| DestinationCidrBlock | GatewayId / NatGatewayId|  Origin  |  State    |
+----------------------+-------------------------+----------+-----------+
|  10.0.0.0/16         |  local                  |  Create… |  active   |
|  0.0.0.0/0           |  igw-0f1e2d3c4b5a69788  |  Create… |  active   |
|  10.0.0.0/16         |  local                  |  Create… |  active   |
|  0.0.0.0/0           |  nat-0123abcd4567ef890  |  Create… |  active   |
+----------------------+-------------------------+----------+-----------+
[[/term]]
<p>Launch a web instance in <code>$PUB</code> and an app instance in <code>$PRIV</code>. From the web server you can SSH to the app server's private IP (10.0.2.x), and the app server can run <code>sudo dnf update</code> through the NAT gateway, but it has no public IP at all.</p>

<div class="warn"><strong>Cost warning:</strong> a NAT gateway is charged per hour and per GB, even when idle. Delete it after the lab: <code>aws ec2 delete-nat-gateway --nat-gateway-id $NAT</code>, then release the Elastic IP with <code>aws ec2 release-address --allocation-id $EIP</code>.</div>

<h2>Design rules</h2>
<ul class="checklist">
  <li>Plan the CIDR so it does not overlap your office network, in case you add a site-to-site VPN later.</li>
  <li>For production, create subnets in two availability zones and one NAT gateway per zone.</li>
  <li>Databases go in private subnets only, with a security group that allows the app servers and nothing else.</li>
</ul>
HTML,
];
