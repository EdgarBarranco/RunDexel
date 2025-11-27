# RunDexel 
## Project Overview:
RunDexel is a PHP application that parses Rundeck patching job output logs and generates a clean, structured Excel report. It provides a fast and readable alternative to manually reviewing raw logs and delivers a reporting experience similar to the one offered by "Ansible Automation Platform".

It is important to mention that no AI was used during the development of this project.

---

## 🚀 Why RunDexel Exists - Project Relevance:

Many organizations are transitioning away from **Ansible Automation Platform** due to recent pricing changes tied to per-host costs.  
However, AAP’s reporting output is still extremely useful, especially during Linux patching operations.

Rundeck logs contain the same data, but reviewing them directly is:

- Time-consuming  
- Hard to visualize across multiple hosts  
- Difficult to share with members of the teams

**RunDexel bridges that gap** by transforming raw Rundeck logs into a structured, human-friendly Excel sheet.

---

## ✅ What RunDexel Does

- Reads Rundeck job execution logs  
- Tokenizes each log line into structured data:
  - **hostname**
  - **step index**
  - **command output**
- Builds a matrix-like representation of job results
- Converts the parsed data into an Excel file using PHPExcel
- Produces output similar to AAP job report and automatically starts the download

---

## 🧠 How It Works - Methodology

RunDexel takes advantage of the Rundeck log format from sequential workflows:
```
time [user@hostname step-index][NORMAL] <command-output>
```

Example for the command 'hostname':
```
16:20:00 [secretUser@DCH719DL5LAB 1][NORMAL] dch719dl5lab
```


### Processing Flow
1. Input log file is uploaded and read line-by-line  
2. String tokenization splits each entry into components  
3. Data is stored in a matrix structure keyed by host and step  
4. A CSV is generated from the matrix  
5. PHPExcel converts the CSV into `.xlsx` format  
6. Final output is ready for review or distribution

This approach makes analysis **simple and fast**.

---

## 🖥️ Development Environment
- A VM running Debian 12 with Apache 2.4.65 and PHP 8.2.29 was created to host the application
- Development was performed using Visual Studio Code from a windows machine
- Sample patching logs to use for testing was provided


---

## 👣  Rundeck job workflow commands

Patching is perform from a rundeck server capable of reaching every server (node) over the management interface/network. Rundeck has a patching job with the following commands which are executed sequentially on each server:

### Pre-patch steps:
1. Pre-Check Os Version
```
hostname; uname -r; uptime
```
2. Pre-check ifconfig -a
```
sudo ifconfig -a
```
3. Pre-check GPFS
```
df -hP | grep -i gpfs
```
4. Pre-Check History
```
sudo cat /root/.bash_history
```
5. Pre-Check Stealth Check
```
sudo stconfig -V ; echo '-------' ; sudo stconfig -S ; echo '-------' ;
sudo stconfig -S | grep -i mode ; echo '-------' ; 
for i in `ls /etc/sysconfig/network-scripts/ifcfg-*`; do 
  sudo cat $i; echo "---------";
done
```
6. Pre-Check Splunk Check
```
'ls -ltr /etc/yum.repos.d/splunk* '
```
7. Pre-Check SSSD Check
```
sudo service sssd status
```
8. Pre-check Oracle Check
```
sudo ps aux | grep -i opmn ; sudo ps aux | grep -i oracle
```
9. Pre-Check Java Check
```
sudo ps aux | grep -i java
```
10. Pre-check PS check
```
ps auxwww
```
11. Pre-Check Cleanup and log keeping
```
sudo cat /etc/fstab ; sudo df -h ; sudo yum clean all ;
sudo ls -ltr /var/cache/yum/* ; sudo rm -rf /var/cache/yum/* ;
"sudo df -h ; cat /proc/mounts | grep -v tmpfs | grep -v autofs | sort | awk '{print $1 $2  $3}' > /tmp/`date +%b`-mounts " ; chmod 666 /tmp/`date +%b`-mounts
```
### Patch
12. Patch
```
sudo yum upgrade -y
```
13. Reboot
```
sudo reboot
```
### Wait for server to become availabe
14. Checking for server to come back up. **This steps runs from the rundeck host and it is a script**
```
#!/usr/bin/sh

echo RD_NODE_NAME is ${RD_NODE_NAME}
echo looping until we can get a positive report from netcat when attempting to connect from the rundeck host to port 22 on $RD_NODE_NAME

#this next command just sets the exit code to 1, alternatively we could (exit 1)
grep nothing /dev/null

#and this while loop just goes until the host running this script can reach the RD_NODE_NAME host on port 22 - the RD_NODE_NAME variable is populated by rundeck applicaiton
until [ $? = 0 ];
do
 sleep 5; nc -z -w 5 -v $RD_NODE_NAME 22;
done

echo '**** SUCCESS ! ****'
```
15. 60 second wait to make sure all is 100% back up
```
sleep 60
```
16. Quick uptime to 100% verify server can be accessed
```
uptime
```
### Post patch check
17. Post-Check Os Version
```
'hostname; uname -r; uptime'
```
18. Post-Check Stealth Check
```
sudo stconfig -V ; echo '-------' ; sudo stconfig -S ;
echo '-------' ; sudo stconfig -S | grep -i mode ; echo '-------' ; sudo
grep -i dns /etc/sysconfig/network-scripts/ifcfg-*
```
19. Post-Check PS check
```
ps auxwww
```
20. Post-Check SSSD Check
```
'sudo service sssd status '
```
21. Post-Check Oracle Check
```
sudo ps aux | grep -i opmn ; sudo ps aux | grep -i oracle
```
22. Post-Check Java Check
```
sudo ps aux | grep -i java
```
23. Post-Check Cleanup and log keeping
```
sudo cat /etc/fstab ; sudo df -h ; sudo yum clean all ;
sudo ls -ltr /var/cache/yum/* ; sudo rm -rf /var/cache/yum/* ; sudo df -h
```
24. Post-Check Mounts comparison
```
'"cat /proc/mounts | grep -v tmpfs | grep -v autofs | sort
| awk ''{print $1 $2 $3}'' | diff /tmp/`date +%b`-mounts - | wc -l"'
```

---

## 📦 Requirements

- PHP 8.2+
- PHPExcel library (Updated copy included. It needed a few changes to work on PHP8) 
- Access to Rundeck job logs


> Note: PHPExcel is deprecated and it is recommended to migrate to `PhpSpreadsheet`, but the availabe version of `PhpSpreadsheet` requires a much newer version of PHP than what it is available in the environment.

---

## 📊 Input and Output Example - Results
### Input Example
![Input Example](./images/input.gif)

### Output Example
![Output Example](./images/output.gif)

---

## 👏 Conclusion

This project was the result of a request from a team working in a large institution facing the challenges presented by the new pricing structure put in place by the Ansible Automation Platform vendor. Their new pricing structure would have resulted in millions of dollars in licensing fees. Rundeck was found to be a suitable alternative solution, but the output logs were found to be difficult to almost impossible to interpret during the server maintenance patching window due to the volume of data collected. Each patch window includes approximately 200 Linux servers (RHEL versions 7, 8, 9, and 10).  The team patches approximately 5000 servers every two months. 

I worked closely with the Linux administrators' patching team during the development of this application, and they are very pleased with the results. Patching window are now completed even faster than before because Rundeck allows them to run the patching process from a single job. With AAP, the patching process had to be performed in 3 steps.
I had prior knowledge of PHP coding, and I wanted to put this experience to use. I am aware that PHP was probably not the best tool for the project, but I wanted something easy to use without the need for special tools, just a web browser.

I will continue following up with the patching team and work with them if there are any changes needed, but so far, this project is working as expected without issues.

---

## 🙌 Acknowledgements

- Rundeck for log execution framework https://www.rundeck.com/
- PHPExcel for Excel generation https://github.com/PHPOffice/PHPExcel
- Inspired by Ansible Automation Platform reporting https://www.redhat.com/en/technologies/management/ansible
- Linux administrators from the organization that requested this applicaiton

---

### ✒️ Author

Edgar Barranco