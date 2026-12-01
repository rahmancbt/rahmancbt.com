<?php
return [
    'title'   => 'AWS Cloud Lab 12: Serverless – Lambda, API Gateway ও DynamoDB দিয়ে একটা REST API',
    'cat'     => 'aws',
    'date'    => '2026-11-28',
    'level'   => 'Intermediate to advanced',
    'time'    => '70 min lab',
    'image'   => '/images/blog/aws-lab-12-lambda-api-gateway-dynamodb.svg',
    'summary' => 'Server ছাড়া REST API: DynamoDB table, Lambda function (Python) execution role সহ, API Gateway (HTTP API) route, CORS, environment variable, CloudWatch log, throttling এবং test – pay-per-request serverless pattern।',
    'lab'     => <<<'LAB'
@overview
**Serverless**-এ কোনো server manage করতে হয় না: Lambda শুধু আপনার code চালায় (request এলে), API Gateway HTTP endpoint দেয়, DynamoDB managed NoSQL database। খরচ শুধু request অনুযায়ী; traffic না থাকলে ~$0, হঠাৎ বাড়লে auto-scale।

অংশ | কাজ
Lambda | event এলে code চালায় (Python/Node…)
API Gateway | HTTPS REST/HTTP endpoint → Lambda
DynamoDB | key-value/document database (managed, scalable)
IAM role | Lambda-কে DynamoDB/log access
Environment variable | config (table নাম ইত্যাদি)

@scenario
GreenLeaf-এর website-এ একটা "contact/subscribe" form। লক্ষ্য: কোনো server ছাড়া একটা API যা POST /contacts-এ data নেয়, DynamoDB-তে রাখে, এবং GET /contacts-এ ফেরত দেয়।

@objectives
- DynamoDB table
- Lambda execution role
- Lambda function (Python)
- API Gateway (HTTP API) route
- CORS ও environment variable
- CloudWatch log
- Throttling ও test

@requirements
- Lab 4 (IAM), Lab 5 (CLI)
- Python বোঝা (হালকা)
- `curl`/Postman

@topology
Client → API Gateway → Lambda → DynamoDB। (উপরের diagram)

@table
Item | Value
Table | contacts (PK: id, string)
Lambda | greenleaf-contacts (python3.12)
Role | lambda-contacts-role (DynamoDB CRUD + logs)
API | HTTP API, routes GET /contacts, POST /contacts
Env | TABLE_NAME=contacts

@step DynamoDB table
#purpose
Data রাখার জায়গা, pay-per-request।
#config
[[term title="Create DynamoDB table"]]
$ aws dynamodb create-table --table-name contacts \
    --attribute-definitions AttributeName=id,AttributeType=S \
    --key-schema AttributeName=id,KeyType=HASH \
    --billing-mode PAY_PER_REQUEST
[[/term]]
#explain
**PAY_PER_REQUEST** (on-demand): capacity planning ছাড়া, request অনুযায়ী বিল – variable traffic-এ ভালো। Primary key (partition key `id`) দিয়ে fast lookup।
#expected
Table "ACTIVE"।

@step Lambda execution role
#purpose
Lambda-কে DynamoDB ও log-এ access (key ছাড়া, role দিয়ে)।
#config
[[term title="Execution role"]]
$ cat trust-lambda.json
{ "Version":"2012-10-17","Statement":[{"Effect":"Allow",
  "Principal":{"Service":"lambda.amazonaws.com"},"Action":"sts:AssumeRole"}] }
$ aws iam create-role --role-name lambda-contacts-role \
    --assume-role-policy-document file://trust-lambda.json
$ aws iam attach-role-policy --role-name lambda-contacts-role \
    --policy-arn arn:aws:iam::aws:policy/service-role/AWSLambdaBasicExecutionRole
$ aws iam put-role-policy --role-name lambda-contacts-role --policy-name ddb-access \
    --policy-document '{"Version":"2012-10-17","Statement":[{"Effect":"Allow",
      "Action":["dynamodb:PutItem","dynamodb:GetItem","dynamodb:Scan"],
      "Resource":"arn:aws:dynamodb:ap-south-1:123456789012:table/contacts"}]}'
[[/term]]
#explain
`AWSLambdaBasicExecutionRole` → CloudWatch Logs; custom inline policy → শুধু এই table-এ নির্দিষ্ট action (least privilege)।
#expected
Role তৈরি।

@step Lambda function (Python)
#purpose
আসল logic: request অনুযায়ী DynamoDB-তে লেখা/পড়া।
#config
`handler.py`:
<pre class="code"><code>import json, os, uuid, boto3
ddb = boto3.resource("dynamodb")
table = ddb.Table(os.environ["TABLE_NAME"])

def handler(event, context):
    method = event["requestContext"]["http"]["method"]
    if method == "POST":
        body = json.loads(event.get("body") or "{}")
        item = {"id": str(uuid.uuid4()), "name": body.get("name"),
                "email": body.get("email")}
        table.put_item(Item=item)
        return resp(201, item)
    if method == "GET":
        items = table.scan().get("Items", [])
        return resp(200, items)
    return resp(405, {"error": "method not allowed"})

def resp(code, data):
    return {"statusCode": code,
            "headers": {"Content-Type": "application/json",
                        "Access-Control-Allow-Origin": "*"},
            "body": json.dumps(data, default=str)}</code></pre>
[[term title="Package and create the function"]]
$ zip function.zip handler.py
$ aws lambda create-function --function-name greenleaf-contacts \
    --runtime python3.12 --handler handler.handler \
    --role arn:aws:iam::123456789012:role/lambda-contacts-role \
    --environment Variables={TABLE_NAME=contacts} \
    --timeout 10 --zip-file fileb://function.zip
[[/term]]
#explain
boto3 Lambda-তে pre-installed। বড় dependency হলে zip-এ বা Lambda Layer-এ। Environment variable দিয়ে config code-এর বাইরে।
#expected
Function তৈরি।

@step API Gateway (HTTP API)
#purpose
Internet থেকে HTTPS endpoint।
#config
[[term title="HTTP API with Lambda integration"]]
$ aws apigatewayv2 create-api --name greenleaf-api --protocol-type HTTP \
    --target arn:aws:lambda:ap-south-1:123456789012:function:greenleaf-contacts
$ aws lambda add-permission --function-name greenleaf-contacts \
    --statement-id apigw --action lambda:InvokeFunction \
    --principal apigateway.amazonaws.com \
    --source-arn "arn:aws:execute-api:ap-south-1:123456789012:apiID/*/*"
[[/term]]
#explain
HTTP API (v2) REST API-র চেয়ে সস্তা ও সহজ। `--target` দিলে default route সব method Lambda-তে পাঠায়; নির্দিষ্ট route (GET /contacts, POST /contacts) আলাদাও করা যায়। `add-permission` ছাড়া API Gateway Lambda ডাকতে পারে না।
#expected
API endpoint (https://apiID.execute-api...amazonaws.com)।

@step CORS, throttling ও environment
#purpose
Browser থেকে call, এবং abuse protection।
#config
[[term title="CORS and throttling"]]
$ aws apigatewayv2 update-api --api-id apiID \
    --cors-configuration AllowOrigins="https://www.greenleaforganic.example",AllowMethods="GET,POST,OPTIONS",AllowHeaders="content-type"
$ aws apigatewayv2 update-stage --api-id apiID --stage-name '$default' \
    --default-route-settings ThrottlingBurstLimit=20,ThrottlingRateLimit=10
[[/term]]
#explain
CORS না দিলে browser cross-origin call block করে। Throttling (rate/burst) দিয়ে DoS/abuse সীমিত। Production-এ auth (Cognito/JWT) যোগ করুন।
#expected
Browser থেকে call কাজ করে, rate limit আছে।

@step Test ও CloudWatch log
#purpose
কাজ করছে কিনা ও ভুল হলে log।
#config
[[term title="Test the API"]]
$ API=https://apiID.execute-api.ap-south-1.amazonaws.com
$ curl -X POST $API/contacts -H "Content-Type: application/json" \
    -d '{"name":"Nadia","email":"nadia@example.com"}'
{"id":"7f3a...","name":"Nadia","email":"nadia@example.com"}
$ curl $API/contacts
[[/term]]
[[term title="Logs"]]
$ aws logs tail /aws/lambda/greenleaf-contacts --follow
[[/term]]
#explain
প্রতিটা Lambda invocation CloudWatch Logs-এ (print/exception সহ)। X-Ray দিয়ে latency trace করা যায়।
#expected
POST item যোগ করে, GET তালিকা দেয়, log-এ invocation।

@verify
[[term title="Verify"]]
$ aws dynamodb scan --table-name contacts --query "Count"
$ aws lambda get-function --function-name greenleaf-contacts --query "Configuration.[Runtime,Timeout,MemorySize]"
$ aws apigatewayv2 get-api --api-id apiID --query "ApiEndpoint"
[[/term]]
- POST করা item DynamoDB-তে।
- API GET/POST কাজ করে, invalid method 405।
- CloudWatch-এ log।

@trouble
Problem | Cause | Fix
500 Internal | code error বা role-এ DynamoDB নেই | log দেখুন, policy
403 from API Gateway | add-permission নেই | lambda add-permission
CORS error browser-এ | CORS config নেই | AllowOrigins সঠিক domain
AccessDenied DynamoDB | role-এ action/resource ভুল | table ARN, action
Cold start slow | বড় package/VPC | package ছোট, provisioned concurrency

@summary
DynamoDB table, least-privilege role, Python Lambda, HTTP API Gateway, CORS ও throttling দিয়ে একটা সম্পূর্ণ serverless REST API বানালাম এবং CloudWatch log দিয়ে যাচাই করলাম – কোনো server ছাড়া।

@outcomes
- Serverless architecture ব্যাখ্যা করতে পারবেন
- Lambda, API Gateway ও DynamoDB যুক্ত করতে পারবেন
- Least-privilege role ও CORS বুঝবেন
- Serverless API debug করতে পারবেন

@practice
1. GET /contacts/{id} route যোগ করে একক item ফেরত দিন।
2. DELETE route ও dynamodb:DeleteItem permission যোগ করুন।
3. SAM/Serverless Framework দিয়ে পুরোটা IaC-তে বানান (Lab 14-এর সাথে)।

@seo
description: AWS Cloud Lab 12 বাংলায়: serverless REST API, AWS Lambda Python, API Gateway HTTP API, DynamoDB, IAM execution role, CORS, throttling ও CloudWatch logs – step-by-step।
keywords: AWS Lambda bangla, serverless API, API Gateway, DynamoDB, lambda python, serverless AWS, rest api lambda
LAB,
];
